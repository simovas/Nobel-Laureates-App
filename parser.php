<?php

require_once('../../config.php');
session_start();    

function parseCSV($filename, $category) {
    if (!file_exists($filename) || !is_readable($filename)) {
        die("Súbor '$filename' neexistuje alebo nie je čitateľný.");
    }

    $file = fopen($filename, 'r');
    $header = fgetcsv($file, 0, ",");
    $data = [];

    while (($row = fgetcsv($file, 0, ",")) !== FALSE) {
        if (count($row) < 9) { 
            echo "Chyba: Riadok v CSV nemá dostatočný počet stĺpcov. Preskakujem...<br>";
            continue;
        }

        $year = trim($row[0]);
        $organisation = NULL;
        $language_sk = $language_en = $genre_sk = $genre_en = NULL;

        if ($category == "Peace") {
            $name = trim($row[1]);
            $surname = trim($row[2]);
            $organisation = trim($row[3]); 
            
            if (!empty($organisation)) {
                $fullname = "";
                $sex = NULL; 
            } else {
                $fullname = trim($name . ' ' . $surname);
                $sex = trim($row[4]);
            }

            $birth_year = trim($row[5]);
            $death_year = trim($row[6]);
            $country = trim($row[7]);
            $contrib_sk = trim($row[8]);
            $contrib_en = trim($row[9]);

        } elseif ($category == "Literature") {
            $name = trim($row[1]);
            $surname = trim($row[2]);
            $fullname = trim($name . ' ' . $surname);
            $sex = trim($row[3]);
            $birth_year = trim($row[4]);
            $death_year = trim($row[5]);
            $country = trim($row[6]);
            $contrib_sk = trim($row[7]);
            $contrib_en = trim($row[8]);
            $language_sk = trim($row[9]);
            $language_en = trim($row[10]); 
            $genre_sk = trim($row[11]);
            $genre_en = trim($row[12]);

        } else {
            $name = trim($row[1]);
            $surname = trim($row[2]);
            $fullname = trim($name . ' ' . $surname);
            $sex = trim($row[3]);
            $birth_year = trim($row[4]);
            $death_year = trim($row[5]);
            $country = trim($row[6]);
            $contrib_sk = trim($row[7]);
            $contrib_en = trim($row[8]);

            if (empty($fullname)) {
                $fullname = trim($row[3]); 
                $sex = NULL; 
            }
        }

        $data[] = [
            'year' => $year,
            'fullname' => $fullname,
            'organisation' => $organisation,
            'sex' => $sex,
            'birth_year' => $birth_year,
            'death_year' => $death_year,
            'country' => $country,
            'category' => $category,
            'contrib_sk' => $contrib_sk,
            'contrib_en' => $contrib_en,
            'language_sk' => $language_sk,
            'language_en' => $language_en,
            'genre_sk' => $genre_sk,
            'genre_en' => $genre_en
        ];
    }

    fclose($file);
    return $data;
}

$categories = [
    "Physics" => "nobel_physics.csv",
    "Chemistry" => "nobel_chemistry.csv",
    "Medicine" => "nobel_medicine.csv",
    "Literature" => "nobel_literature.csv",
    "Peace" => "nobel_peace.csv"
];

$_SESSION['nobel_data'] = [];
foreach ($categories as $category => $file) {
    $_SESSION['nobel_data'] = array_merge($_SESSION['nobel_data'], parseCSV($file, $category));
}

echo "Dáta načítané do SESSION.";

echo "<pre>";
print_r($_SESSION['nobel_data']);
echo "</pre>";

