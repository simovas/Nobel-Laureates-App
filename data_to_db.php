<?php

require_once('../../config.php');
session_start();

$db = connectDatabase($hostname, $database, $username, $password);

if (!empty($_SESSION['nobel_data'])) {
    $nobel_data = $_SESSION['nobel_data'];

    try {
        $db->beginTransaction();

        foreach ($nobel_data as $row) {
            proccessNobelEntry($db, $row);    
        }

        $db->commit();
        echo "Dáta úspešne zapísané do databázy.";

        unset($_SESSION['nobel_data']);

    } catch (Exception $e) {
        $db->rollBack();
        echo "Chyba pri vkladaní do databázy: " . $e->getMessage();
    }
}  

function proccessNobelEntry($db, $row) {
    $laureate_id = insertLaureate(
    $db, 
    $row['fullname'] ?? '',  
    $row['organisation'] ?? '', 
    $row['sex'] ?? '', 
    $row['birth_year'] ?? '', 
    $row['death_year'] ?? ''
);

    $country_id = insertCountry($db, $row['country']);
   linkLaureateToCountry($db, $laureate_id, $country_id);
    $prize_id = insertPrize(
    $db,
    $row['year'],
    $row['category'],
    $row['contrib_sk'],
    $row['contrib_en']
);

insertLiteratureDetails($db, $row, $prize_id);

 linkLaureateToPrize($db, $laureate_id, $prize_id);


}



function insertCountry($db, $country_string) {
    if (empty($country_string)) {
        return null; 
    }

    $countries = array_map('trim', explode(',', $country_string));

    $countries = array_map(function($country) {
        $country = trim(preg_replace('/\(born in (.+?)\)/i', '$1', $country)); 
        $country = preg_replace('/^the\s+/i', '', $country);
        return $country;
    }, $countries);

    $countries = array_filter($countries, fn($c) => !empty($c));

    $country_ids = [];

    foreach ($countries as $country) {
        $stmt = $db->prepare("SELECT id FROM countries WHERE country_name = :country_name");
        $stmt->execute([':country_name' => $country]);
        $country_id = $stmt->fetchColumn();

        if (!$country_id) {
            $stmt = $db->prepare("INSERT INTO countries (country_name) VALUES (:country_name)");
            $stmt->execute([':country_name' => $country]);
            $country_id = $db->lastInsertId();
        }
        $country_ids[] = $country_id;
    }

    return $country_ids; 
}


function insertLaureate($db, $fullname, $organisation, $sex, $birth_year, $death_year) {
    $fullname = trim($fullname);
    $fullname = $fullname === '' ? NULL : $fullname;
    $organisation = trim($organisation);
    $organisation = $fullname === NULL && $organisation !== '' ? $organisation : NULL;

    $birth_year = !empty($birth_year) ? $birth_year : NULL;
    $death_year = !empty($death_year) ? $death_year : NULL;

    $stmt = $db->prepare("
        SELECT id FROM laureates 
        WHERE (fullname = :fullname OR organisation = :organisation) 
        AND (fullname IS NOT NULL OR organisation IS NOT NULL)
    ");
    $stmt->execute([
        ':fullname' => $fullname,
        ':organisation' => $organisation
    ]);
    $laureate_id = $stmt->fetchColumn();

    if ($laureate_id) {
        return $laureate_id;
    }

    $stmt = $db->prepare("
        INSERT INTO laureates (fullname, organisation, sex, birth_year, death_year) 
        VALUES (:fullname, :organisation, :sex, :birth_year, :death_year)
    ");

    $stmt->bindValue(':fullname', $fullname, $fullname !== NULL ? PDO::PARAM_STR : PDO::PARAM_NULL);
    $stmt->bindValue(':organisation', $organisation, $organisation !== NULL ? PDO::PARAM_STR : PDO::PARAM_NULL);
    $stmt->bindValue(':sex', $sex, PDO::PARAM_STR);
    $stmt->bindValue(':birth_year', $birth_year, $birth_year !== NULL ? PDO::PARAM_STR : PDO::PARAM_NULL);
    $stmt->bindValue(':death_year', $death_year, $death_year !== NULL ? PDO::PARAM_STR : PDO::PARAM_NULL);

    $stmt->execute();

    return $db->lastInsertId();
}



function insertPrize($db, $year, $category, $contrib_sk, $contrib_en, $details_id = NULL) {
    $stmt = $db->prepare("
        SELECT id FROM prizes 
        WHERE year = :year 
          AND category = :category
          AND (contrib_sk = :contrib_sk OR contrib_en = :contrib_en)
    ");
    $stmt->execute([
        ':year' => $year,
        ':category' => $category,
        ':contrib_sk' => $contrib_sk,
        ':contrib_en' => $contrib_en
    ]);
    $prize_id = $stmt->fetchColumn();

    if (!$prize_id) {
        $stmt = $db->prepare("
            INSERT INTO prizes (year, category, contrib_sk, contrib_en, details_id) 
            VALUES (:year, :category, :contrib_sk, :contrib_en, :details_id)
        ");
        $stmt->execute([
            ':year' => $year,
            ':category' => $category,
            ':contrib_sk' => $contrib_sk,
            ':contrib_en' => $contrib_en,
            ':details_id' => $details_id
        ]);

        $prize_id = $db->lastInsertId();
    }

    return $prize_id;
}



function insertLiteratureDetails($db, $row, $prize_id) {
    if (!isset($row['language_sk']) || empty($row['language_sk'])) {
        return;
    }

    $stmt = $db->prepare("
        SELECT id FROM prize_details 
        WHERE language_sk = :language_sk 
          AND language_en = :language_en 
          AND genre_sk = :genre_sk 
          AND genre_en = :genre_en
    ");
    $stmt->execute([
        ':language_sk' => $row['language_sk'],
        ':language_en' => $row['language_en'],
        ':genre_sk' => $row['genre_sk'],
        ':genre_en' => $row['genre_en']
    ]);

    $details_id = $stmt->fetchColumn();

    if (!$details_id) {
        $stmt = $db->prepare("
            INSERT INTO prize_details (language_sk, language_en, genre_sk, genre_en) 
            VALUES (:language_sk, :language_en, :genre_sk, :genre_en)
        ");
        $stmt->execute([
            ':language_sk' => $row['language_sk'],
            ':language_en' => $row['language_en'],
            ':genre_sk' => $row['genre_sk'],
            ':genre_en' => $row['genre_en']
        ]);

        $details_id = $db->lastInsertId();
    }

    $stmt = $db->prepare("
        UPDATE prizes SET details_id = :details_id WHERE id = :prize_id
    ");
    $stmt->execute([
        ':details_id' => $details_id,
        ':prize_id' => $prize_id
    ]);
}




function linkLaureateToCountry($db, $laureate_id, $country_ids) {
    if (empty($country_ids)) {
        return;
    }

    foreach ($country_ids as $country_id) {
        $stmt = $db->prepare("
            INSERT INTO laureates_countries (laureate_id, country_id) 
            VALUES (:laureate_id, :country_id)
        ");
        $stmt->execute([
            ':laureate_id' => $laureate_id,
            ':country_id' => $country_id
        ]);
    }
}

function linkLaureateToPrize($db, $laureate_id, $prize_id) {
    $stmt = $db->prepare("
        INSERT INTO laureates_prizes (laureate_id, prize_id) 
        VALUES (:laureate_id, :prize_id)
    ");
    $stmt->execute([
        ':laureate_id' => $laureate_id,
        ':prize_id' => $prize_id
    ]);
}


?>

