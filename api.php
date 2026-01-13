<?php

//nebude mat ziaden frontend, len api

//ak budeme debuggovat a nebudeme vediet co sa deje lebo nebude vypisovat chyby
// treba pozriet chyby nginxu (toto zapneme v terminali)
// cd /var/log/nginx/
// sudo error.log
// uplne na konci bude chyba vypisana


require_once('../../config.php');  // $conn
require_once('Laureate.class.php');

$laureate = new Laureate($conn);

header("Content-Type: application/json");

 //vsetky parametre sa beru z URI, napr
// https://node8.webte.fei.stuba.sk/cv3/api/v0/laureates/1/prizes/1/ // toto je get
//                      -> hlavny endpoint pre api (api/v0)
//                      -> cv3 bude orenovy adresar nasej web aplikacie    
//                    -> kazdy laureat ma identifikator a aj kazda jeho cena
// https://node8.webte.fei.stuba.sk/cv3/api/v0/laureates
//                      -> malo by vratit zoznam vsetkych laureatov
// POST, GET, PUT , DELETE - CRUD: Create, Read, Update, Delete

$method = $_SERVER['REQUEST_METHOD']; //poziadavka
$route = explode('/', $_GET['route']);

switch ($method) {  //logika funguje na tom aka metoda pride
    case 'GET':
        if ($route[0] == 'laureates' && count($route) == 1) { //ak je to len laureates
            http_response_code(200); //kod 200: existuje
            echo json_encode($laureate->index());  // Get all laureates
            break;
        } elseif ($route[0] == 'laureates' && count($route) == 2 && is_numeric($route[1])) { //ak su v uri 2 prvky a je tam cislo, a cislo vytiahneme tak to bude id

            $id = $route[1];
            $data = $laureate->show($id);
            if ($data) { //ak su nejake data
                http_response_code(200); //kod 200 successs
                echo json_encode($data); //z hlaviciek kluce a hodnot spravi hodnoty pre tieto kluce v json objekte
                break;
            }
        }
        http_response_code(404);
        echo json_encode(['message' => 'Not found']);
        break;

    case 'POST':
    if ($route[0] == 'laureates' && count($route) == 1) {
        $data = json_decode(file_get_contents('php://input'), true);

        foreach ($data as $key => $value) {
            if (!isset($data[$key]) || $data[$key] === '') {
                $data[$key] = null;
            }
        }

        $newID = $laureate->store(
            $data['country'],
            $data['sex'] ?? null, 
            $data['birth_year'] ?? null, 
            $data['death_year'] ?? null, 
            $data['fullname']   ?? null, 
            $data['organisation'] ?? null
        );

        if (!is_numeric($newID)) {
            http_response_code(400);
            echo json_encode([
                'message' => "Takyto laureat uz existuje, vyberte ine meno/organizaciu",
                'error' => $newID // obsahuje duplicitu
            ]);
            break;
        }


        if (!empty($data['category']) && !empty($data['year'])) {
                    $prizeResult = $laureate->createPrize($newID, $data);

                    if (!is_numeric($prizeResult)) {
                        http_response_code(400);
                        echo json_encode([
                            'message' => "Laureát bol vytvorený, ale nastala chyba pri ukladaní ceny",
                            'error' => $prizeResult
                        ]);
                        break;
                    }
                }

                // 3. Vrátenie vytvoreného laureáta
                $new_laureate = $laureate->show($newID);
                http_response_code(201);
                echo json_encode([
                    'message' => "Laureát bol úspešne vytvorený",
                    'data' => $new_laureate
                ]);
                break;
            }

    //JSON
    if ($route[0] == 'laureates' && isset($route[1]) && $route[1] == 'batch') {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(['message' => 'Očakáva sa pole objektov (JSON array).']);
            break;
        }

        $created = 0;
        $errors = [];

        foreach ($data as $index => $entry) {
            foreach ($entry as $key => $value) {
                if (!isset($entry[$key]) || $entry[$key] === '') {
                    $entry[$key] = null;
                }
            }

            $newId = $laureate->store(
                $entry['country'],
                $entry['sex'] ?? null,
                $entry['birth_year'] ?? null,
                $entry['death_year'] ?? null,
                $entry['fullname'] ?? null,
                $entry['organisation'] ?? null
            );

            if (!is_numeric($newId)) {
                $errors[] = [
                    'index' => $index,
                    'message' => 'Chyba pri ukladaní laureáta',
                    'error' => $newId
                ];
                continue;
            }

            if (!empty($entry['category']) && !empty($entry['year'])) {
                $prizeResult = $laureate->createPrize($newId, $entry);
                if (!is_numeric($prizeResult)) {
                    $errors[] = [
                        'index' => $index,
                        'message' => 'Laureát vytvorený, chyba pri ukladaní ceny',
                        'error' => $prizeResult
                    ];
                }
            }

            $created++;
        }

        http_response_code(201);
        echo json_encode([
            'message' => "Import dokončený: {$created} úspešných, " . count($errors) . " chýb.",
            'errors' => $errors
        ]);
        break;
    }

    if ($route[0] === 'laureates' && is_numeric($route[1]) && isset($route[2]) && $route[2] === 'prize') {
        $laureateId = intval($route[1]);
        $data = json_decode(file_get_contents('php://input'), true);

        // Over existenciu laureáta
        if (!$laureate->show($laureateId)) {
            http_response_code(404);
            echo json_encode(['message' => 'Laureát neexistuje.']);
            break;
        }

        // Vytvor cenu
        $result = $laureate->createPrize($laureateId, $data);

        if (!is_numeric($result)) {
            http_response_code(400);
            echo json_encode(['message' => 'Chyba pri vytváraní ceny', 'error' => $result]);
            break;
        }

        http_response_code(201);
        echo json_encode(['message' => 'Cena bola úspešne pridaná']);
        break;
    }

    http_response_code(400);
    echo json_encode(['message' => 'Bad request']);
    break;

        //specialny pripad postu -> treba kontrolovat ci upravujeme zaznam ktory existuje
    case 'PUT':
    if ($route[0] == 'laureates' && is_numeric($route[1])) {
        $id = intval($route[1]);
        $data = json_decode(file_get_contents('php://input'), true);

        // Over, či existuje
        $exists = $laureate->show($id);
        if (!$exists) {
            http_response_code(404);
            echo json_encode(['message' => 'Laureát neexistuje']);
            break;
        }

        // Aktualizuj základné údaje
        $updateResult = $laureate->update($id, $data);
        if ($updateResult !== true) {
            http_response_code(400);
            echo json_encode(['message' => 'Chyba pri úprave laureáta', 'error' => $updateResult]);
            break;
        }


        $prizeUpdate = $laureate->updatePrize($id, $data);
            if ($prizeUpdate !== true) {
                http_response_code(400);
                echo json_encode(['message' => 'Laureát bol upravený, ale chyba pri úprave ceny', 'error' => $prizeUpdate]);
                break;
            }


        http_response_code(200);
        echo json_encode(['message' => 'Laureát úspešne upravený']);
        break;
}

    case 'DELETE': 
        if ($route[0] == 'laureates' && count($route) == 2 && is_numeric($route[1])) {
            $id = $route[1];
            $exist = $laureate->show($id);
            if (!$exist) {
                http_response_code(404);
                echo json_encode(['message' => 'Not found']);
                break;
            }

            $status = $laureate->destroy($id);

            if ($status != 0) {
                http_response_code(400);
                echo json_encode(['message' => "Bad request", 'data' => $status]);
                break;
            }

            http_response_code(201);
            echo json_encode(['message' => "Deleted successfully"]);
            break;

        }
        http_response_code(404);
        echo json_encode(['message' => 'Not found']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}