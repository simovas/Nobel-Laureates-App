<?php

use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 *     name="laureates",
 *     description="Operácie pre prácu s laureátmi a ich cenami"
 * )
 */
class Laureate {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * @OA\Get(
     *     path="/laureates",
     *     tags={"Laureates"},
     *     summary="Získa zoznam všetkých laureátov",
     *     @OA\Response(
     *         response=200,
     *         description="Zoznam laureátov",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="fullname", type="string", nullable=true),
     *                 @OA\Property(property="organisation", type="string", nullable=true),
     *                 @OA\Property(property="sex", type="string", nullable=true),
     *                 @OA\Property(property="birth_year", type="integer", nullable=true),
     *                 @OA\Property(property="death_year", type="integer", nullable=true),
     *                 @OA\Property(property="years", type="string"),
     *                 @OA\Property(property="categories", type="string"),
     *                 @OA\Property(property="countries", type="string")
     *             )
     *         )
     *     )
     * )
     */
    public function index() {
        //ziska vsetkych laureatov a vsetko o prizes 
        $sql = "
            SELECT 
                l.id,
                l.fullname,
                l.organisation,
                l.sex,
                l.birth_year,
                l.death_year,
                GROUP_CONCAT(DISTINCT p.year ORDER BY p.year DESC SEPARATOR ', ') AS years,
                GROUP_CONCAT(DISTINCT p.category ORDER BY p.category SEPARATOR ', ') AS categories,
                GROUP_CONCAT(DISTINCT c.country_name ORDER BY c.country_name SEPARATOR ', ') AS countries
            FROM laureates l
            LEFT JOIN laureates_prizes lp ON l.id = lp.laureate_id
            LEFT JOIN prizes p ON lp.prize_id = p.id
            LEFT JOIN laureates_countries lc ON l.id = lc.laureate_id
            LEFT JOIN countries c ON lc.country_id = c.id
            GROUP BY l.id
            ORDER BY MIN(p.year) DESC
        ";

        $stmt = $this->db->prepare($sql);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

/**
 * @OA\Get(
 *     path="/laureates/{id}",
 *     tags={"Laureates"},
 *     summary="Získa detailné informácie o jednom laureátovi",
 *     operationId="getLaureateById",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="ID laureáta",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Detail laureáta",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="id", type="integer", example=5),
 *             @OA\Property(property="fullname", type="string", example="Pierre Curie", nullable=true),
 *             @OA\Property(property="organisation", type="string", example=null, nullable=true),
 *             @OA\Property(property="sex", type="string", example="M", nullable=true),
 *             @OA\Property(property="birth_year", type="integer", example=1859, nullable=true),
 *             @OA\Property(property="death_year", type="integer", example=1906, nullable=true),
 *             @OA\Property(property="country", type="string", example="France"),
 *             @OA\Property(property="year", type="integer", example=1903),
 *             @OA\Property(property="category", type="string", example="Physics"),
 *             @OA\Property(property="contrib_sk", type="string", example="za objav spontánnej rádioaktivity"),
 *             @OA\Property(property="contrib_en", type="string", example="for his discovery of spontaneous radioactivity"),
 *             @OA\Property(property="language_sk", type="string", example=null, nullable=true),
 *             @OA\Property(property="language_en", type="string", example=null, nullable=true),
 *             @OA\Property(property="genre_sk", type="string", example=null, nullable=true),
 *             @OA\Property(property="genre_en", type="string", example=null, nullable=true)
 *         )
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Laureát neexistuje"
 *     )
 * )
 */
    public function show($id) {
        $stmt = $this->db->prepare("SELECT * FROM laureates WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        try {
            $stmt->execute();
            $laureate = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }

        if (!$laureate) return null;

        // Krajina
        $stmt = $this->db->prepare("SELECT c.country_name FROM countries c JOIN laureates_countries lc ON c.id = lc.country_id WHERE lc.laureate_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $country = $stmt->fetchColumn();
        $laureate['country'] = $country;

        // Cena – prva
        $stmt = $this->db->prepare("
            SELECT p.*, pd.language_sk, pd.language_en, pd.genre_sk, pd.genre_en
            FROM prizes p
            JOIN laureates_prizes lp ON lp.prize_id = p.id
            LEFT JOIN prize_details pd ON p.details_id = pd.id
            WHERE lp.laureate_id = :id
            LIMIT 1
        ");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $prize = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($prize) {
            $laureate['year'] = $prize['year'];
            $laureate['category'] = $prize['category'];
            $laureate['contrib_sk'] = $prize['contrib_sk'];
            $laureate['contrib_en'] = $prize['contrib_en'];
            $laureate['language_sk'] = $prize['language_sk'];
            $laureate['language_en'] = $prize['language_en'];
            $laureate['genre_sk'] = $prize['genre_sk'];
            $laureate['genre_en'] = $prize['genre_en'];
        }

        return $laureate;
    }


/**
 * Create a new laureate.
 *
 * @OA\Post(
 *     path="/laureates",
 *     tags={"laureates"},
 *     summary="Vytvorenie nového laureáta",
 *     operationId="createLaureate",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"country", "contrib_sk", "contrib_en", "category", "year"},
 *             @OA\Property(property="fullname", type="string", example="Marie Curie"),
 *             @OA\Property(property="organisation", type="string", example="University of Paris"),
 *             @OA\Property(property="sex", type="string", enum={"M", "F"}, example="F"),
 *             @OA\Property(property="birth_year", type="integer", example=1867),
 *             @OA\Property(property="death_year", type="integer", example=1934),
 *             @OA\Property(property="country", type="string", example="France"),
 *             @OA\Property(property="year", type="integer", example=1903),
 *             @OA\Property(property="category", type="string", example="Chemistry"),
 *             @OA\Property(property="contrib_sk", type="string", example="za výskum rádioaktívnych prvkov"),
 *             @OA\Property(property="contrib_en", type="string", example="for research on radioactive elements"),
 *             @OA\Property(property="language_sk", type="string", example="slovenčina"),
 *             @OA\Property(property="language_en", type="string", example="Slovak"),
 *             @OA\Property(property="genre_sk", type="string", example="poézia"),
 *             @OA\Property(property="genre_en", type="string", example="poetry")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Laureát bol úspešne vytvorený",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="Laureát bol úspešne vytvorený"),
 *             @OA\Property(property="data", type="object")
 *         )
 *     ),
 *     @OA\Response(
 *         response=400,
 *         description="Chyba pri vytváraní laureáta",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="Chyba pri vytváraní laureáta"),
 *             @OA\Property(property="error", type="string", example="Laureát s rovnakým menom alebo organizáciou už existuje.")
 *         )
 *     )
 * )
 */
    public function store($country, $sex = null, $birth_year = null, $death_year =null, $fullname = null, $organisation = null) {
        // 0. Over, či už existuje laureát s rovnakým fullname alebo organisation
        $check = $this->db->prepare("
            SELECT id FROM laureates 
            WHERE fullname = :fullname OR organisation = :organisation
        ");
        $check->bindValue(':fullname', $fullname ?: null, is_null($fullname) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $check->bindValue(':organisation', $organisation ?: null, is_null($organisation) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $check->execute();
        $exists = $check->fetch();

        if ($exists) {
            return "Laureát s rovnakým menom alebo organizáciou už existuje.";
        }

        //vkladame do tabulky laureates
        $stmt = $this->db->prepare("INSERT INTO laureates (fullname, organisation, sex, birth_year, death_year) VALUES (:fullname, :organisation, :sex, :birth_year, :death_year)");
        
        //bindujeme parametre
        $stmt->bindValue(':fullname', $fullname ?: null, is_null($fullname) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':organisation', $organisation ?: null, is_null($organisation) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':sex', $sex ?: null, is_null($sex) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':birth_year', $birth_year, is_null($birth_year) ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':death_year', $death_year, is_null($death_year) ? PDO::PARAM_NULL : PDO::PARAM_INT);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }

        $laureateId = $this->db->lastInsertId();

         //ziskanie id krajiny alebo vytvorenie novej, co pouzijeme dalej na prepojovaciu tabulku
        $countryId = $this->getOrCreateCountryId($country);
        if (!$countryId) {
            return "Chyba: Nepodarilo sa ziskat alebo vytvorit krajinu.";
        }

        //dame id aj laureata aj country to prepojovacej tabulky
        $stmtLink = $this->db->prepare("INSERT INTO laureates_countries (laureate_id, country_id) 
                                        VALUES (:laureate_id, :country_id)");
        $stmtLink->bindParam(':laureate_id', $laureateId, PDO::PARAM_INT);
        $stmtLink->bindParam(':country_id', $countryId, PDO::PARAM_INT);

        try {
            $stmtLink->execute();
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }

        return $laureateId;
    }


    //ziska id krajiny alebo vytvori novu
    private function getOrCreateCountryId($countryName) {
        $stmt = $this->db->prepare("SELECT id FROM countries WHERE country_name = :name");
        $stmt->bindParam(':name', $countryName, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && isset($result['id'])) { //ak krajina uz existuje
            return $result['id'];
        }

        // ak krajina neexistuje, vytvor ju
        //dame ju do tabulky countries
        $insert = $this->db->prepare("INSERT INTO countries (country_name) VALUES (:name)");
        $insert->bindParam(':name', $countryName, PDO::PARAM_STR);
        try {
            $insert->execute();
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            return null;
        }
    }


/**
 * @OA\Post(
 *     path="/laureates/{id}/prize",
 *     tags={"laureates"},
 *     summary="Pridá cenu k existujúcemu laureátovi",
 *     operationId="createPrize",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="ID laureáta",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"year", "category", "contrib_sk", "contrib_en"},
 *             @OA\Property(property="year", type="integer", example=2023),
 *             @OA\Property(property="category", type="string", example="Literature"),
 *             @OA\Property(property="contrib_sk", type="string", example="za významný prínos k literatúre"),
 *             @OA\Property(property="contrib_en", type="string", example="for significant contribution to literature"),
 *             @OA\Property(property="language_sk", type="string", example="slovenčina"),
 *             @OA\Property(property="language_en", type="string", example="Slovak"),
 *             @OA\Property(property="genre_sk", type="string", example="poézia"),
 *             @OA\Property(property="genre_en", type="string", example="poetry")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Cena bola úspešne pridaná"
 *     ),
 *     @OA\Response(
 *         response=400,
 *         description="Chyba pri vytváraní ceny"
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Laureát neexistuje"
 *     )
 * )
 */
    public function createPrize($laureateId, $data) {
    $detailsId = null;

    if (strtolower(trim($data['category'])) === 'literature') {
        // Skús nájsť existujúci detail
        $check = $this->db->prepare("
            SELECT id FROM prize_details 
            WHERE language_sk = :language_sk 
            AND language_en = :language_en 
            AND genre_sk = :genre_sk 
            AND genre_en = :genre_en
        ");
        $check->bindValue(':language_sk', $data['language_sk'] ?? null);
        $check->bindValue(':language_en', $data['language_en'] ?? null);
        $check->bindValue(':genre_sk', $data['genre_sk'] ?? null);
        $check->bindValue(':genre_en', $data['genre_en'] ?? null);
        $check->execute();
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing && isset($existing['id'])) {
            $detailsId = $existing['id']; // použijeme existujúce ID
        } else {
            // inak vytvor nový záznam
            $stmtDetails = $this->db->prepare("
                INSERT INTO prize_details (language_sk, language_en, genre_sk, genre_en)
                VALUES (:language_sk, :language_en, :genre_sk, :genre_en)
            ");
            $stmtDetails->bindValue(':language_sk', $data['language_sk'] ?? null, is_null($data['language_sk']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmtDetails->bindValue(':language_en', $data['language_en'] ?? null, is_null($data['language_en']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmtDetails->bindValue(':genre_sk', $data['genre_sk'] ?? null, is_null($data['genre_sk']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmtDetails->bindValue(':genre_en', $data['genre_en'] ?? null, is_null($data['genre_en']) ? PDO::PARAM_NULL : PDO::PARAM_STR);

            try {
                $stmtDetails->execute();
                $detailsId = $this->db->lastInsertId();
            } catch (PDOException $e) {
                return "Error (prize_details): " . $e->getMessage();
            }
        }
    }


    // 2. Vloženie do prizes (s details_id ak existuje)
    $stmtPrize = $this->db->prepare("
        INSERT INTO prizes (year, category, contrib_sk, contrib_en, details_id)
        VALUES (:year, :category, :contrib_sk, :contrib_en, :details_id)
    ");
    $stmtPrize->bindValue(':year', $data['year'], PDO::PARAM_INT);
    $stmtPrize->bindValue(':category', $data['category'], PDO::PARAM_STR);
    $stmtPrize->bindValue(':contrib_sk', $data['contrib_sk'] ?? null, is_null($data['contrib_sk']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmtPrize->bindValue(':contrib_en', $data['contrib_en'] ?? null, is_null($data['contrib_en']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmtPrize->bindValue(':details_id', $detailsId, is_null($detailsId) ? PDO::PARAM_NULL : PDO::PARAM_INT);

    try {
        $stmtPrize->execute();
        $prizeId = $this->db->lastInsertId();
    } catch (PDOException $e) {
        return "Error (prizes): " . $e->getMessage();
    }

    // 3. Prepojenie do laureates_prizes
    $stmtLink = $this->db->prepare("
        INSERT INTO laureates_prizes (laureate_id, prize_id)
        VALUES (:laureate_id, :prize_id)
    ");
    $stmtLink->bindValue(':laureate_id', $laureateId, PDO::PARAM_INT);
    $stmtLink->bindValue(':prize_id', $prizeId, PDO::PARAM_INT);

    try {
        $stmtLink->execute();
    } catch (PDOException $e) {
        return "Error (laureates_prizes): " . $e->getMessage();
    }

    return $prizeId;
}
/**
 * @OA\Put(
 *     path="/laureates/{id}",
 *     tags={"laureates"},
 *     summary="Aktualizuje existujúceho laureáta",
 *     operationId="updateLaureate",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="ID laureáta",
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             @OA\Property(property="fullname", type="string", example="Albert Einstein"),
 *             @OA\Property(property="organisation", type="string", example="Princeton University"),
 *             @OA\Property(property="sex", type="string", enum={"M", "F"}, example="M"),
 *             @OA\Property(property="birth_year", type="integer", example=1879),
 *             @OA\Property(property="death_year", type="integer", example=1955),
 *             @OA\Property(property="country", type="string", example="Switzerland")
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Laureát úspešne upravený"
 *     ),
 *     @OA\Response(
 *         response=400,
 *         description="Chyba pri úprave laureáta"
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Laureát neexistuje"
 *     )
 * )
 */
public function update($id, $data) {
    // 0. Over duplicitu mena alebo organizácie (ale ignoruj aktuálny záznam)
    $check = $this->db->prepare("
        SELECT id FROM laureates 
        WHERE (fullname = :fullname OR organisation = :organisation)
        AND id != :id
        LIMIT 1
    ");
    $check->bindValue(':fullname', $data['fullname'] ?? '', PDO::PARAM_STR);
    $check->bindValue(':organisation', $data['organisation'] ?? '', PDO::PARAM_STR);
    $check->bindValue(':id', $id, PDO::PARAM_INT);
    $check->execute();
    $duplicate = $check->fetch();

    if ($duplicate) {
        return "Laureát s rovnakým menom alebo organizáciou už existuje.";
    }

    
    $stmt = $this->db->prepare("
        UPDATE laureates 
        SET fullname = :fullname,
            organisation = :organisation,
            sex = :sex,
            birth_year = :birth_year,
            death_year = :death_year
        WHERE id = :id
    ");

    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':fullname', $data['fullname'] ?? null, empty($data['fullname']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':organisation', $data['organisation'] ?? null, empty($data['organisation']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':sex', $data['sex'] ?? null, empty($data['sex']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':birth_year', $data['birth_year'] ?? null, empty($data['birth_year']) ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':death_year', $data['death_year'] ?? null, empty($data['death_year']) ? PDO::PARAM_NULL : PDO::PARAM_INT);

    try {
        $stmt->execute();
    } catch (PDOException $e) {
        return "Error (laureates): " . $e->getMessage();
    }
    // Ak je zadaný názov krajiny, aktualizuj country prepojenie
    if (!empty($data['country'])) { //zadane z httpie
        $result = $this->updateCountry($id, $data['country']);
        if ($result !== true) {
            return $result; // Vráť chybové hlásenie, ak zlyhá
        }
    }
    return true;
}


public function updateCountry($laureateId, $countryName) {
    if (!$countryName) {
        return "Country name is required.";
    }

    // 1. Zisti, či krajina už existuje
    $stmt = $this->db->prepare("SELECT id FROM countries WHERE country_name = :country_name LIMIT 1");
    $stmt->bindParam(':country_name', $countryName, PDO::PARAM_STR);
    $stmt->execute();
    $country = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($country) {
        $countryId = $country['id'];
    } else {
        // 2. Ak nie, vytvor ju
        $insert = $this->db->prepare("INSERT INTO countries (country_name) VALUES (:country_name)");
        $insert->bindParam(':country_name', $countryName, PDO::PARAM_STR);
        try {
            $insert->execute();
            $countryId = $this->db->lastInsertId();
        } catch (PDOException $e) {
            return "Error inserting country: " . $e->getMessage();
        }
    }

    // 3. Aktualizuj prepojenie laureát-krajina
    $update = $this->db->prepare("UPDATE laureates_countries SET country_id = :country_id WHERE laureate_id = :laureate_id");
    $update->bindParam(':country_id', $countryId, PDO::PARAM_INT);
    $update->bindParam(':laureate_id', $laureateId, PDO::PARAM_INT);

    try {
        $update->execute();
    } catch (PDOException $e) {
        return "Error updating laureate-country: " . $e->getMessage();
    }

    return true;
}


/**
 * @OA\Put(
 *     path="/laureates/{id}",
 *     summary="Upraví laureáta a jeho cenu",
 *     operationId="updateLaureate",
 *     tags={"laureates"},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         description="ID existujúceho laureáta",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             @OA\Property(property="fullname", type="string", example="Marie Curie"),
 *             @OA\Property(property="organisation", type="string", example=null),
 *             @OA\Property(property="sex", type="string", example="F"),
 *             @OA\Property(property="birth_year", type="integer", example=1867),
 *             @OA\Property(property="death_year", type="integer", example=1934),
 *             @OA\Property(property="country", type="string", example="France"),
 *             @OA\Property(property="year", type="integer", example=1903),
 *             @OA\Property(property="category", type="string", example="Physics"),
 *             @OA\Property(property="contrib_sk", type="string", example="za objavy rádioaktivity"),
 *             @OA\Property(property="contrib_en", type="string", example="for discoveries in radioactivity"),
 *             @OA\Property(property="language_sk", type="string", example="francúzština"),
 *             @OA\Property(property="language_en", type="string", example="French"),
 *             @OA\Property(property="genre_sk", type="string", example="vedecká literatúra"),
 *             @OA\Property(property="genre_en", type="string", example="scientific literature")
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Laureát úspešne upravený"
 *     ),
 *     @OA\Response(
 *         response=400,
 *         description="Chyba pri úprave laureáta alebo ceny"
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Laureát neexistuje"
 *     )
 * )
 */
public function updatePrize($laureateId, $data) {
    $detailsId = null;

    // 1. Ak je to "Literature", over alebo vytvor prize_details
    if (strtolower(trim($data['category'])) === 'literature') {
        $check = $this->db->prepare("
            SELECT id FROM prize_details 
            WHERE language_sk = :language_sk 
            AND language_en = :language_en 
            AND genre_sk = :genre_sk 
            AND genre_en = :genre_en
        ");
        $check->bindValue(':language_sk', $data['language_sk'] ?? null);
        $check->bindValue(':language_en', $data['language_en'] ?? null);
        $check->bindValue(':genre_sk', $data['genre_sk'] ?? null);
        $check->bindValue(':genre_en', $data['genre_en'] ?? null);
        $check->execute();
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $detailsId = $existing['id'];
        } else {
            $stmtInsertDetails = $this->db->prepare("
                INSERT INTO prize_details (language_sk, language_en, genre_sk, genre_en)
                VALUES (:language_sk, :language_en, :genre_sk, :genre_en)
            ");
            $stmtInsertDetails->bindValue(':language_sk', $data['language_sk'] ?? null, PDO::PARAM_STR);
            $stmtInsertDetails->bindValue(':language_en', $data['language_en'] ?? null, PDO::PARAM_STR);
            $stmtInsertDetails->bindValue(':genre_sk', $data['genre_sk'] ?? null, PDO::PARAM_STR);
            $stmtInsertDetails->bindValue(':genre_en', $data['genre_en'] ?? null, PDO::PARAM_STR);

            try {
                $stmtInsertDetails->execute();
                $detailsId = $this->db->lastInsertId();
            } catch (PDOException $e) {
                return "Error creating prize_details: " . $e->getMessage();
            }
        }
    }

    // 2. Overenie existencie rovnakého záznamu v prizes (aj s details_id)
    $stmtCheckPrize = $this->db->prepare("
        SELECT id FROM prizes 
        WHERE year = :year AND category = :category 
        AND contrib_sk = :contrib_sk AND contrib_en = :contrib_en 
        AND details_id ".($detailsId ? "= :details_id" : "IS NULL")
    );
    $stmtCheckPrize->bindValue(':year', $data['year'], PDO::PARAM_INT);
    $stmtCheckPrize->bindValue(':category', $data['category'], PDO::PARAM_STR);
    $stmtCheckPrize->bindValue(':contrib_sk', $data['contrib_sk'] ?? null, PDO::PARAM_STR);
    $stmtCheckPrize->bindValue(':contrib_en', $data['contrib_en'] ?? null, PDO::PARAM_STR);
    if ($detailsId) {
        $stmtCheckPrize->bindValue(':details_id', $detailsId, PDO::PARAM_INT);
    }
    $stmtCheckPrize->execute();
    $existingPrize = $stmtCheckPrize->fetch(PDO::FETCH_ASSOC);

    if ($existingPrize) {
        $prizeId = $existingPrize['id'];
    } else {
        // 3. Vytvor nový prize záznam
        $stmtNewPrize = $this->db->prepare("
            INSERT INTO prizes (year, category, contrib_sk, contrib_en, details_id)
            VALUES (:year, :category, :contrib_sk, :contrib_en, :details_id)
        ");
        $stmtNewPrize->bindValue(':year', $data['year'], PDO::PARAM_INT);
        $stmtNewPrize->bindValue(':category', $data['category'], PDO::PARAM_STR);
        $stmtNewPrize->bindValue(':contrib_sk', $data['contrib_sk'] ?? null, PDO::PARAM_STR);
        $stmtNewPrize->bindValue(':contrib_en', $data['contrib_en'] ?? null, PDO::PARAM_STR);
        $stmtNewPrize->bindValue(':details_id', $detailsId, $detailsId ? PDO::PARAM_INT : PDO::PARAM_NULL);
        
        try {
            $stmtNewPrize->execute();
            $prizeId = $this->db->lastInsertId();
        } catch (PDOException $e) {
            return "Error inserting prize: " . $e->getMessage();
        }
    }

    // 4. Aktualizácia laureates_prizes – nie INSERT, ale UPDATE
    $stmtUpdateLink = $this->db->prepare("
        UPDATE laureates_prizes
        SET prize_id = :prize_id
        WHERE laureate_id = :laureate_id
    ");
    $stmtUpdateLink->bindValue(':prize_id', $prizeId, PDO::PARAM_INT);
    $stmtUpdateLink->bindValue(':laureate_id', $laureateId, PDO::PARAM_INT);

    try {
        $stmtUpdateLink->execute();
    } catch (PDOException $e) {
        return "Error updating laureates_prizes: " . $e->getMessage();
    }

    return true;
}



   /**
 * @OA\Delete(
 *     path="/laureates/{id}",
 *     summary="Zmaže laureáta a všetky súvisiace údaje, ktoré už nik nepoužíva",
 *     operationId="deleteLaureate",
 *     tags={"laureates"},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         description="ID laureáta, ktorý sa má zmazať",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Laureát úspešne zmazaný"
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="Laureát neexistuje"
 *     ),
 *     @OA\Response(
 *         response=400,
 *         description="Zmazanie sa nepodarilo"
 *     )
 * )
 */
    public function destroy($id) {
        // 1. Najprv zistíme, ktoré ceny sú naviazané na laureáta
        $stmt = $this->db->prepare("SELECT prize_id FROM laureates_prizes WHERE laureate_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $prizeLinks = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 2. Vymažeme väzby laureates_prizes
        $stmt = $this->db->prepare("DELETE FROM laureates_prizes WHERE laureate_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        // 3. Vymažeme väzbu s country (laureates_countries)
        $stmt = $this->db->prepare("DELETE FROM laureates_countries WHERE laureate_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        // 4. Skontrolujeme, ktoré ceny sú už sirotami (nie sú priradené žiadnemu laureátovi)
        foreach ($prizeLinks as $prizeId) {
            // zistíme, či ešte existuje niekto, kto má túto cenu
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM laureates_prizes WHERE prize_id = :pid");
            $stmt->bindParam(':pid', $prizeId, PDO::PARAM_INT);
            $stmt->execute();
            $count = $stmt->fetchColumn();

            if ($count == 0) {
                // najprv zistíme, či existuje details_id
                $stmt = $this->db->prepare("SELECT details_id FROM prizes WHERE id = :pid");
                $stmt->bindParam(':pid', $prizeId, PDO::PARAM_INT);
                $stmt->execute();
                $detailsId = $stmt->fetchColumn();

                // vymažeme cenu
                $stmt = $this->db->prepare("DELETE FROM prizes WHERE id = :pid");
                $stmt->bindParam(':pid', $prizeId, PDO::PARAM_INT);
                $stmt->execute();

                // ak existuje details_id, zistíme či sa ešte používa
                if ($detailsId) {
                    $stmt = $this->db->prepare("SELECT COUNT(*) FROM prizes WHERE details_id = :did");
                    $stmt->bindParam(':did', $detailsId, PDO::PARAM_INT);
                    $stmt->execute();
                    $dcount = $stmt->fetchColumn();

                    if ($dcount == 0) {
                        $stmt = $this->db->prepare("DELETE FROM prize_details WHERE id = :did");
                        $stmt->bindParam(':did', $detailsId, PDO::PARAM_INT);
                        $stmt->execute();
                    }
                }
            }
        }

        // 5. A nakoniec samotného laureáta
        $stmt = $this->db->prepare("DELETE FROM laureates WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        try {
            $stmt->execute();
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }

        return 0;
    }


}