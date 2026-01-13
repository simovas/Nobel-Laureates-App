<!DOCTYPE html>
<html lang="sk">
<head>
  <meta charset="UTF-8">
  <title>Nobeloví laureáti</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body>
<div class="container mt-4">

  <!-- Filtrovacie comboboxy -->
  <div class="row mb-3">
    <div class="col-md-4">
      <label for="filterYear" class="form-label">Filter podľa roku:</label>
      <select id="filterYear" class="form-select">
        <option value="">Všetky roky</option>
      </select>
    </div>
    <div class="col-md-4">
      <label for="filterCategory" class="form-label">Filter podľa kategórie:</label>
      <select id="filterCategory" class="form-select">
        <option value="">Všetky kategórie</option>
      </select>
    </div>
    <div class="col-md-4">
      <label for="filterCountry" class="form-label">Filter podľa krajiny:</label>
      <select id="filterCountry" class="form-select">
        <option value="">Všetky krajiny</option>
      </select>
    </div>
  </div>

  <div class="col-md-12 mt-3 text-end">
    <button id="applyFilters" class="btn btn-primary">Filtrovať</button>
  </div>
  <br>
  <br>
  <div class="text-end mb-3">
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#laureateModal">
      <i class="bi bi-plus-circle"></i> Vytvoriť laureáta
    </button>
  </div>

  <div class="text-end mb-3">
  <label for="jsonUpload" class="btn btn-secondary">
    <i class="bi bi-upload"></i> Importovať JSON
    <input type="file" id="jsonUpload" accept=".json" style="display:none;">
  </label>
</div>


<div id="notification" class="alert d-none" role="alert"></div>


  <h4 class="mt-4">Zoznam laureátov</h4>


  <table id="nobelTable" class="display table table-striped">
    <thead>
    <tr>
      <th>Laureát</th>
      <th>Roky</th>
      <th>Kategórie</th>
      <th>Krajiny</th>
      <th>Upraviť</th>
      <th>Vymazať</th>
      <th>Pridať cenu</th> 
    </tr>
    </thead>
    <tbody></tbody>
  </table>
</div>


<!-- Potvrdzovací modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Potvrdenie</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
      </div>
      <div class="modal-body" id="confirmMessage">
        Si si istý, že chceš pokračovať?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zrušiť</button>
        <button type="button" class="btn btn-danger" id="confirmYes">Áno</button>
      </div>
    </div>
  </div>
</div>


<!-- Modal na pridanie laureáta -->
<div class="modal fade" id="laureateModal" tabindex="-1" aria-labelledby="laureateModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="laureateForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="laureateModalLabel">Nový laureát</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
      </div>

      <div class="modal-body">
        <!-- Údaje o laureátovi -->
        <div class="mb-2">
          <label for="fullname" class="form-label">Meno</label>
          <input type="text" class="form-control" id="fullname">
        </div>
        <div class="mb-2">
          <label for="organisation" class="form-label">Organizácia</label>
          <input type="text" class="form-control" id="organisation">
        </div>
        <div class="mb-2">
          <label for="sex" class="form-label">Pohlavie</label>
          <select id="sex" class="form-select">
            <option value="">Vyber</option>
            <option value="M">Muž</option>
            <option value="F">Žena</option>
          </select>
        </div>
        <div class="mb-2">
          <label for="birth_year" class="form-label">Rok narodenia</label>
          <input type="number" class="form-control" id="birth_year">
        </div>
        <div class="mb-2">
          <label for="death_year" class="form-label">Rok úmrtia</label>
          <input type="number" class="form-control" id="death_year">
        </div>
        <div class="mb-2">
          <label for="country" class="form-label">Krajina</label>
          <input type="text" class="form-control" id="country" required>
        </div>

        <hr>
        <!-- Údaje o cene -->
        <h6>Údaje o cene</h6>

        <div class="mb-2">
          <label for="prize_year" class="form-label">Rok udelenia ceny</label>
          <input type="number" class="form-control" id="prize_year" required>
        </div>

        <div class="mb-2">
          <label for="prize_category" class="form-label">Kategória</label>
          <select id="prize_category" class="form-select" required>
            <option value="">Vyber kategóriu</option>
            <option value="Physics">Physics</option>
            <option value="Chemistry">Chemistry</option>
            <option value="Medicine">Medicine</option>
            <option value="Peace">Peace</option>
            <option value="Literature">Literature</option>
          </select>
        </div>

        <div class="mb-2">
          <label for="contrib_sk" class="form-label">Prínos (SK)</label>
          <input type="text" class="form-control" id="contrib_sk">
        </div>

        <div class="mb-2">
          <label for="contrib_en" class="form-label">Prínos (EN)</label>
          <input type="text" class="form-control" id="contrib_en">
        </div>

        <!-- Literárne polia (skryté, ak nie je Literature) -->
        <div id="literatureFields" style="display: none;">
          <div class="mb-2">
            <label for="language_sk" class="form-label">Jazyk (SK)</label>
            <input type="text" class="form-control" id="language_sk">
          </div>
          <div class="mb-2">
            <label for="language_en" class="form-label">Jazyk (EN)</label>
            <input type="text" class="form-control" id="language_en">
          </div>
          <div class="mb-2">
            <label for="genre_sk" class="form-label">Žáner (SK)</label>
            <input type="text" class="form-control" id="genre_sk">
          </div>
          <div class="mb-2">
            <label for="genre_en" class="form-label">Žáner (EN)</label>
            <input type="text" class="form-control" id="genre_en">
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Uložiť</button>
      </div>
    </form>
    
  </div>
</div>

<!-- Modal na úpravu laureáta -->
<div class="modal fade" id="editLaureateModal" tabindex="-1" aria-labelledby="editLaureateModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="editForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editLaureateModalLabel">Upraviť laureáta</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
      </div>

      <div class="modal-body">
        <!-- Základné údaje -->
        <div class="mb-2">
          <label for="fullname" class="form-label">Meno</label>
          <input type="text" class="form-control" id="e_fullname">
        </div>
        <div class="mb-2">
          <label for="organisation" class="form-label">Organizácia</label>
          <input type="text" class="form-control" id="e_organisation">
        </div>
        <div class="mb-2">
          <label for="sex" class="form-label">Pohlavie</label>
          <select id="e_sex" class="form-select">
            <option value="">Vyber</option>
            <option value="M">Muž</option>
            <option value="F">Žena</option>
          </select>
        </div>
        <div class="mb-2">
          <label for="birth_year" class="form-label">Rok narodenia</label>
          <input type="number" class="form-control" id="e_birth_year">
        </div>
        <div class="mb-2">
          <label for="death_year" class="form-label">Rok úmrtia</label>
          <input type="number" class="form-control" id="e_death_year">
        </div>
        <div class="mb-2">
          <label for="country" class="form-label">Krajina</label>
          <input type="text" class="form-control" id="e_country">
        </div>

        <hr>

        <!-- Cena -->
        <h6>Údaje o cene</h6>
        <div class="mb-2">
          <label for="e_prize_year" class="form-label">Rok udelenia ceny</label>
          <input type="number" class="form-control" id="e_prize_year">
        </div>
        <div class="mb-2">
          <label for="e_prize_category" class="form-label">Kategória</label>
          <select id="e_prize_category" class="form-select">
            <option value="">Vyber kategóriu</option>
            <option value="Physics">Physics</option>
            <option value="Chemistry">Chemistry</option>
            <option value="Medicine">Medicine</option>
            <option value="Peace">Peace</option>
            <option value="Literature">Literature</option>
          </select>
        </div>
        <div class="mb-2">
          <label for="e_contrib_sk" class="form-label">Prínos (SK)</label>
          <input type="text" class="form-control" id="e_contrib_sk">
        </div>
        <div class="mb-2">
          <label for="e_contrib_en" class="form-label">Prínos (EN)</label>
          <input type="text" class="form-control" id="e_contrib_en">
        </div>

        <!-- Len ak je "Literature" -->
        <div id="e_literatureFields" style="display: none;">
          <div class="mb-2">
            <label for="e_language_sk" class="form-label">Jazyk (SK)</label>
            <input type="text" class="form-control" id="e_language_sk">
          </div>
          <div class="mb-2">
            <label for="e_language_en" class="form-label">Jazyk (EN)</label>
            <input type="text" class="form-control" id="e_language_en">
          </div>
          <div class="mb-2">
            <label for="e_genre_sk" class="form-label">Žáner (SK)</label>
            <input type="text" class="form-control" id="e_genre_sk">
          </div>
          <div class="mb-2">
            <label for="e_genre_en" class="form-label">Žáner (EN)</label>
            <input type="text" class="form-control" id="e_genre_en">
          </div>
        </div>
      </div> <!-- TOTO je správne zatvorenie modal-body -->

      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Uložiť zmeny</button>
      </div>
    </form>
  </div>
</div>


<!-- Modal na pridanie ceny pre existujúceho laureáta -->
<div class="modal fade" id="addPrizeModal" tabindex="-1" aria-labelledby="addPrizeModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="addPrizeForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addPrizeModalLabel">Pridať cenu pre laureáta</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
      </div>

      <div class="modal-body">
        <div class="mb-2">
          <label for="prize_year" class="form-label">Rok udelenia ceny</label>
          <input type="number" class="form-control" id="prize_year2" required>
        </div>

        <div class="mb-2">
          <label for="prize_category" class="form-label">Kategória</label>
          <select id="prize_category2" class="form-select" required>
            <option value="">Vyber kategóriu</option>
            <option value="Physics">Physics</option>
            <option value="Chemistry">Chemistry</option>
            <option value="Medicine">Medicine</option>
            <option value="Peace">Peace</option>
            <option value="Literature">Literature</option>
          </select>
        </div>

        <div class="mb-2">
          <label for="contrib_sk" class="form-label">Prínos (SK)</label>
          <input type="text" class="form-control" id="contrib_sk2">
        </div>

        <div class="mb-2">
          <label for="contrib_en" class="form-label">Prínos (EN)</label>
          <input type="text" class="form-control" id="contrib_en2">
        </div>

        <!-- Literárne polia – zobrazia sa iba ak je zvolená kategória Literature -->
        <div id="literatureFields2" style="display: none;">
          <div class="mb-2">
            <label for="language_sk" class="form-label">Jazyk (SK)</label>
            <input type="text" class="form-control" id="language_sk2">
          </div>
          <div class="mb-2">
            <label for="language_en" class="form-label">Jazyk (EN)</label>
            <input type="text" class="form-control" id="language_en2">
          </div>
          <div class="mb-2">
            <label for="genre_sk" class="form-label">Žáner (SK)</label>
            <input type="text" class="form-control" id="genre_sk2">
          </div>
          <div class="mb-2">
            <label for="genre_en" class="form-label">Žáner (EN)</label>
            <input type="text" class="form-control" id="genre_en2">
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Pridať cenu</button>
      </div>
    </form>
  </div>
</div>


<script> 

////////////////////////////////////////////////////////////////////////
//validation
function validateAddPrizeForm() {
  let valid = true;

  function setError(id, message) {
    const input = document.getElementById(id);
    input.classList.add('is-invalid');

    let feedback = input.nextElementSibling;
    if (!feedback || !feedback.classList.contains('invalid-feedback')) {
      feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      input.parentNode.appendChild(feedback);
    }
    feedback.textContent = message;
    valid = false;
  }

  // Reset chýb
  document.querySelectorAll('#addPrizeForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
  document.querySelectorAll('#addPrizeForm .invalid-feedback').forEach(el => el.remove());

  const year = document.getElementById('prize_year2').value.trim();
  const category = document.getElementById('prize_category2').value;
  const contrib_sk = document.getElementById('contrib_sk2').value.trim();
  const contrib_en = document.getElementById('contrib_en2').value.trim();

  if (!year) setError('prize_year2', 'Toto pole je povinné.');
  if (!category) setError('prize_category2', 'Vyber kategóriu.');
  if (!contrib_sk) setError('contrib_sk2', 'Toto pole je povinné.');
  if (!contrib_en) setError('contrib_en2', 'Toto pole je povinné.');

  if (category === 'Literature') {
    ['language_sk2', 'language_en2', 'genre_sk2', 'genre_en2'].forEach(id => {
      if (!document.getElementById(id).value.trim()) {
        setError(id, 'Toto pole je povinné pri kategórii Literature.');
      }
    });
  }

  return valid;
}


function validateEditForm() {
  let valid = true;

  function setError(id, message) {
    const input = document.getElementById(id);
    input.classList.add('is-invalid');

    let feedback = input.nextElementSibling;
    if (!feedback || !feedback.classList.contains('invalid-feedback')) {
      feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      input.parentNode.appendChild(feedback);
    }
    feedback.textContent = message;
    valid = false;
  }

  // Reset chýb
  document.querySelectorAll('#editForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
  document.querySelectorAll('#editForm .invalid-feedback').forEach(el => el.remove());

  const fullname = document.getElementById('e_fullname').value.trim();
  const organisation = document.getElementById('e_organisation').value.trim();
  const country = document.getElementById('e_country').value.trim();
  const prize_year = document.getElementById('e_prize_year').value.trim();
  const prize_category = document.getElementById('e_prize_category').value;
  const contrib_sk = document.getElementById('e_contrib_sk').value.trim();
  const contrib_en = document.getElementById('e_contrib_en').value.trim();

  if (!fullname && !organisation) {
    setError('e_fullname', 'Vyplň meno alebo organizáciu.');
    setError('e_organisation', 'Vyplň meno alebo organizáciu.');
  }

  if (!country) setError('e_country', 'Toto pole je povinné.');
  if (!prize_year) setError('e_prize_year', 'Toto pole je povinné.');
  if (!prize_category) setError('e_prize_category', 'Vyber kategóriu.');
  if (!contrib_sk) setError('e_contrib_sk', 'Toto pole je povinné.');
  if (!contrib_en) setError('e_contrib_en', 'Toto pole je povinné.');

  if (prize_category === 'Literature') {
    const fields = ['e_language_sk', 'e_language_en', 'e_genre_sk', 'e_genre_en'];
    for (let id of fields) {
      if (!document.getElementById(id).value.trim()) {
        setError(id, 'Toto pole je povinné pri kategórii Literature.');
      }
    }
  }

  return valid;
}


function validateLaureateForm() {
  let valid = true;

  // Helper funkcia na nastavenie chyby
  function setError(id, message) {
    const input = document.getElementById(id);
    input.classList.add('is-invalid');

    let feedback = input.nextElementSibling;
    if (!feedback || !feedback.classList.contains('invalid-feedback')) {
      feedback = document.createElement('div');
      feedback.className = 'invalid-feedback';
      input.parentNode.appendChild(feedback);
    }
    feedback.textContent = message;
    valid = false;
  }

  // Reset chýb
  document.querySelectorAll('#laureateForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
  document.querySelectorAll('#laureateForm .invalid-feedback').forEach(el => el.remove());

  const fullname = document.getElementById('fullname').value.trim();
  const organisation = document.getElementById('organisation').value.trim();
  const country = document.getElementById('country').value.trim();
  const prize_year = document.getElementById('prize_year').value.trim();
  const prize_category = document.getElementById('prize_category').value;
  const contrib_sk = document.getElementById('contrib_sk').value.trim();
  const contrib_en = document.getElementById('contrib_en').value.trim();

  if (!fullname && !organisation) {
    setError('fullname', 'Vyplň meno alebo organizáciu.');
    setError('organisation', 'Vyplň meno alebo organizáciu.');
  }

  if (!country) setError('country', 'Toto pole je povinné.');
  if (!prize_year) setError('prize_year', 'Toto pole je povinné.');
  if (!prize_category) setError('prize_category', 'Vyber kategóriu.');
  if (!contrib_sk) setError('contrib_sk', 'Toto pole je povinné.');
  if (!contrib_en) setError('contrib_en', 'Toto pole je povinné.');

  if (prize_category === 'Literature') {
    const fields = ['language_sk', 'language_en', 'genre_sk', 'genre_en'];
    for (let id of fields) {
      if (!document.getElementById(id).value.trim()) {
        setError(id, 'Toto pole je povinné pri kategórii Literature.');
      }
    }
  }

  return valid;
}



//notification
function showNotification(message, type = 'success') {
  const box = document.getElementById('notification');
  box.textContent = message;
  box.className = `alert alert-${type}`;
  box.classList.remove('d-none');

  setTimeout(() => box.classList.add('d-none'), 4000); // auto-hide po 4s
}



//delete modal
function confirmAction(message, onConfirm) {
  document.getElementById('confirmMessage').textContent = message;
  const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
  modal.show();

  const yesBtn = document.getElementById('confirmYes');

  // Zruš predchádzajúci handler
  const newBtn = yesBtn.cloneNode(true);
  yesBtn.parentNode.replaceChild(newBtn, yesBtn);

  newBtn.addEventListener('click', () => {
    modal.hide();
    onConfirm();
  });
}


////////////////////////////////////////////////////////////////////////
//delete laureate
function deleteLaureate(id) {
  confirmAction("Naozaj chceš vymazať tohto laureáta?", async () => {
    try {
      const res = await fetch(`/cv2/api/v0/laureates/${id}`, {
        method: 'DELETE'
      });

      const result = await res.json();

      if (res.ok) {
        showNotification(result.message || "Laureát bol úspešne vymazaný.", "success");
        setTimeout(() => location.reload(), 1000);
      } else {
        showNotification("Chyba pri mazaní: " + (result.message || "Neznáma chyba"), "danger");
        console.error("Chyba:", result);
      }
    } catch (err) {
      showNotification("Chyba spojenia s API.", "danger");
      console.error("Chyba:", err);
    }
  });
}


//pridanie ceny k existujucemu laureatovi
//1. zobrazenie skrytie literarnych poli
document.getElementById('prize_category2').addEventListener('change', function () {
  const isLiterature = this.value === 'Literature';
  document.getElementById('literatureFields2').style.display = isLiterature ? 'block' : 'none';
});

// 2. zobrazenie modalu
let currentPrizeLaureateId = null;

function openPrizeModal(laureateId) {
  currentPrizeLaureateId = laureateId;

  // Resetni všetky polia formulára
  document.getElementById('prize_year2').value = "";
  document.getElementById('prize_category2').value = "";
  document.getElementById('contrib_sk2').value = "";
  document.getElementById('contrib_en2').value = "";
  document.getElementById('language_sk2').value = "";
  document.getElementById('language_en2').value = "";
  document.getElementById('genre_sk2').value = "";
  document.getElementById('genre_en2').value = "";
  document.getElementById('literatureFields2').style.display = "none";

  const modal = new bootstrap.Modal(document.getElementById('addPrizeModal'));
  modal.show();
}

//3. submitovanie ceny
document.getElementById('addPrizeForm').addEventListener('submit', async function (e) {
  e.preventDefault();
  if (!validateAddPrizeForm()) return;

  const data = {
    year: document.getElementById('prize_year2').value,
    category: document.getElementById('prize_category2').value,
    contrib_sk: document.getElementById('contrib_sk2').value,
    contrib_en: document.getElementById('contrib_en2').value
  };

  if (data.category === 'Literature') {
    data.language_sk = document.getElementById('language_sk2').value;
    data.language_en = document.getElementById('language_en2').value;
    data.genre_sk = document.getElementById('genre_sk2').value;
    data.genre_en = document.getElementById('genre_en2').value;
  }

  try {
    const res = await fetch(`/cv2/api/v0/laureates/${currentPrizeLaureateId}/prize`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });

    const result = await res.json();

    if (res.ok) {
      showNotification(result.message || "Cena bola úspešne pridaná.", "success");
      setTimeout(() => location.reload(), 1000);
    } else {
      showNotification("Chyba: " + (result.message || "Nepodarilo sa pridať cenu."), "danger");
      console.error(result);
    }
  } catch (error) {
    showNotification("Chyba spojenia s API.", "danger");
    console.error(error);
  }
});



/////////////
//editovanie laureata a jeho ceny

// na vyplnenie udajov v tabulke
let editingLaureateId = null;

async function editLaureate(id) {
  try {
    const res = await fetch(`/cv2/api/v0/laureates/${id}`);
    const data = await res.json();

    if (!res.ok) {
      showNotification("Nepodarilo sa načítať údaje o laureátovi.", "danger");
      return;
    }

    // Ulož ID pre submit
    editingLaureateId = id;

    // Predvyplň formulár
    document.getElementById('e_fullname').value = data.fullname || "";
    document.getElementById('e_organisation').value = data.organisation || "";
    document.getElementById('e_sex').value = data.sex || "";
    document.getElementById('e_birth_year').value = data.birth_year || "";
    document.getElementById('e_death_year').value = data.death_year || "";
    document.getElementById('e_country').value = data.country || "";

    document.getElementById('e_prize_year').value = data.year || "";
    document.getElementById('e_prize_category').value = data.category || "";
    document.getElementById('e_contrib_sk').value = data.contrib_sk || "";
    document.getElementById('e_contrib_en').value = data.contrib_en || "";

    if (data.category === "Literature") {
      document.getElementById('e_literatureFields').style.display = "block";
      document.getElementById('e_language_sk').value = data.language_sk || "";
      document.getElementById('e_language_en').value = data.language_en || "";
      document.getElementById('e_genre_sk').value = data.genre_sk || "";
      document.getElementById('e_genre_en').value = data.genre_en || "";
    } else {
      document.getElementById('e_literatureFields').style.display = "none";
    }


    // Otvor modal
    const modal = new bootstrap.Modal(document.getElementById('editLaureateModal'));
    modal.show();

  } catch (error) {
    showNotification("Chyba spojenia pri načítaní údajov.", "danger");
    console.error(error);
  }
}

  //polia viditelne na zaklade kategorie vybranej
document.getElementById('e_prize_category').addEventListener('change', function () {
    document.getElementById('e_literatureFields').style.display = this.value === 'Literature' ? 'block' : 'none';
  });


  //submitovanie upraveneho laureata, formular
document.getElementById('editForm').addEventListener('submit', async function (e) {
  e.preventDefault();
    if (!validateEditForm()) return;


  const data = {
    fullname: document.getElementById('e_fullname').value,
    organisation: document.getElementById('e_organisation').value,
    sex: document.getElementById('e_sex').value,
    birth_year: document.getElementById('e_birth_year').value,
    death_year: document.getElementById('e_death_year').value,
    country: document.getElementById('e_country').value,
    year: document.getElementById('e_prize_year').value,
    category: document.getElementById('e_prize_category').value,
    contrib_sk: document.getElementById('e_contrib_sk').value,
    contrib_en: document.getElementById('e_contrib_en').value
  };

    if (data.category === "Literature") {
      data.language_sk = document.getElementById('e_language_sk').value;
      data.language_en = document.getElementById('e_language_en').value;
      data.genre_sk = document.getElementById('e_genre_sk').value;
      data.genre_en = document.getElementById('e_genre_en').value;
}



  try {
    const res = await fetch(`/cv2/api/v0/laureates/${editingLaureateId}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });

    const result = await res.json();

  if (res.ok) {
    showNotification(result.message || "Laureát bol úspešne upravený.", "success");
    setTimeout(() => location.reload(), 1000);
  } else {
    showNotification(result.error || result.message || "Nepodarilo sa upraviť laureáta.", "danger");
  }

  } catch (error) {
    showNotification("Chyba spojenia s API", "danger");
    console.error("Fetch error:", error);
  }
});


/////////////////////////////////////////////////////////////
//tvorba laureata

document.getElementById('laureateForm').addEventListener('submit', async function (e) {
  e.preventDefault();

  if (!validateLaureateForm()) return;
    

    const data = {
      fullname: document.getElementById('fullname').value,
      organisation: document.getElementById('organisation').value,
      sex: document.getElementById('sex').value,
      birth_year: document.getElementById('birth_year').value,
      death_year: document.getElementById('death_year').value,
      country: document.getElementById('country').value,
      year: document.getElementById('prize_year').value,
      category: document.getElementById('prize_category').value,
      contrib_sk: document.getElementById('contrib_sk').value,
      contrib_en: document.getElementById('contrib_en').value
    };

    // Ak je vybraná kategória "Literature", pridaj aj literárne polia
    if (data.category === 'Literature') {
      data.language_sk = document.getElementById('language_sk').value;
      data.language_en = document.getElementById('language_en').value;
      data.genre_sk = document.getElementById('genre_sk').value;
      data.genre_en = document.getElementById('genre_en').value;
    }

    try {
      const res = await fetch('/cv2/api/v0/laureates', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const result = await res.json();

      if (res.ok) {
        showNotification(result.message || "Laureát bol úspešne vytvorený.", "success");
        setTimeout(() => location.reload(), 1000);
      } else {
        showNotification("Chyba: " + (result.message || "Nepodarilo sa vytvoriť laureáta."), "danger");
        console.log("Chyba:", result);
      }
    } catch (error) {
      showNotification("Chyba spojenia s API", "danger");
      console.error("Fetch error:", error);
    }
  });


  //////////////////////////////////////////////////////////////////////
  //JSON

  document.getElementById('jsonUpload').addEventListener('change', async function () {
  const file = this.files[0];
  if (!file) return;

  try {
    const text = await file.text();
    const jsonData = JSON.parse(text);

    const res = await fetch('/cv2/api/v0/laureates/batch', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(jsonData)
    });

    const result = await res.json();

    if (res.ok) {
      showNotification(result.message, "success");
      setTimeout(() => location.reload(), 1000);
    } else {
      showNotification("Chyba pri importe: " + (result.message || "Neznáma chyba"), "danger");
      console.error(result);
    }

  } catch (err) {
    showNotification("Chybný súbor alebo JSON.", "danger");
    console.error(err);
  }
});



  document.getElementById('prize_category').addEventListener('change', function () {
    const litFields = document.getElementById('literatureFields');
    litFields.style.display = (this.value === 'Literature') ? 'block' : 'none';
  });



  //////////////////////////////////////////////////
  //filtrovanie a datatable
function updateColumnVisibility() {
    const year = $('#filterYear').val();
    const category = $('#filterCategory').val();
    const country = $('#filterCountry').val();
    const table = $('#nobelTable').DataTable();
    table.column(1).visible(!year);
    table.column(2).visible(!category);
    table.column(3).visible(!country);
}

function getFiltersFromURL() {
    const urlParams = new URLSearchParams(window.location.search);
    $('#filterYear').val(urlParams.get('year') || '');
    $('#filterCategory').val(urlParams.get('category') || '');
    $('#filterCountry').val(urlParams.get('country') || '');
}

function applyFiltersToURL() {
    const params = new URLSearchParams();
    const year = $('#filterYear').val();
    const category = $('#filterCategory').val();
    const country = $('#filterCountry').val();
    if (year) params.set('year', year);
    if (category) params.set('category', category);
    if (country) params.set('country', country);
    window.location.search = params.toString();
}

document.getElementById('applyFilters').addEventListener('click', applyFiltersToURL);

fetch('/cv2/api/v0/laureates')
    .then(res => res.json())
    .then(data => {
        const table = $('#nobelTable').DataTable({
            data: data,
            columns: [
                {
                    data: null,
                    render: item => `<a href="laureate.php?id=${item.id}">${item.fullname || item.organisation || "Neznámy"}</a>`
                },
                { data: 'years' },
                { data: 'categories' },
                { data: 'countries' },
                {
                    data: null,
                    render: item => `<button onclick="editLaureate(${item.id})" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></button>`,
                    orderable: false
                },
                {
                    data: null,
                    render: item => `<button onclick="deleteLaureate(${item.id})" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>`,
                    orderable: false
                },
                {
                    data: null,
                    render: item => `<button onclick="openPrizeModal(${item.id})" class="btn btn-sm btn-info"><i class="bi bi-plus-circle"></i></button>`,
                    orderable: false
                }
            ]

        });

        const years = new Set(), categories = new Set(), countries = new Set();
        data.forEach(item => {
            item.years?.split(', ').forEach(y => years.add(y));
            item.categories?.split(', ').forEach(c => categories.add(c));
            item.countries?.split(', ').forEach(co => countries.add(co));
        });
        [...years].sort().forEach(y => $('#filterYear').append(`<option value="${y}">${y}</option>`));
        [...categories].sort().forEach(c => $('#filterCategory').append(`<option value="${c}">${c}</option>`));
        [...countries].sort().forEach(co => $('#filterCountry').append(`<option value="${co}">${co}</option>`));

        $.fn.dataTable.ext.search.push((settings, row) => {
            const y = $('#filterYear').val();
            const c = $('#filterCategory').val();
            const co = $('#filterCountry').val();
            const rowYears = row[1].split(', ');
            const rowCategories = row[2].split(', ');
            const rowCountries = row[3].split(', ');
            return (!y || rowYears.includes(y)) &&
                (!c || rowCategories.includes(c)) &&
                (!co || rowCountries.includes(co));
        });

        getFiltersFromURL();
        table.draw();
    });
$('#filterYear, #filterCategory, #filterCountry').on('change', () => {
    table.draw();
    updateColumnVisibility();

});

</script>

</body>
</html>
