
document.getElementById('laureateForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const data = {
        fullname: document.getElementById('fullname').value,
        organisation: document.getElementById('organisation').value,
        gender: document.getElementById('sex').value,
        birth: document.getElementById('birth_year').value,
        death: document.getElementById('death_year').value,
        country: document.getElementById('country').value
    };

    const res = await fetch('/cv2/api/v0/laureates', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });

    const result = await res.json();

    if (res.ok) {
        alert(result.message || "Laureát bol vytvorený.");
        location.reload();
    } else {
        alert("Chyba: " + (result.message || "Nepodarilo sa vytvoriť laureáta."));
    }
});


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
                    render: item => `<button onclick="openPrizeModal(${item.id})" class="btn btn-sm btn-info"><i class="bi bi-plus-circle"></i> Pridať cenu</button>`,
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