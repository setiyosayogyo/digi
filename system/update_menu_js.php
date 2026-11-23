<script>
function openPage2(modulName, menu = null, data = null) {
    // Siapkan data awal
    let bodyData = 'modul=' + encodeURIComponent(modulName);
    
    if (menu) {
        bodyData += '&menu=' + encodeURIComponent(menu);
    }

    // Jika ada data tambahan dalam bentuk JSON
    if (data && typeof data === 'object') {
        for (let key in data) {
            if (data.hasOwnProperty(key)) {
                bodyData += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(data[key]);
            }
        }
    }

    console.log('bodyData:', bodyData);

    // Kirim ke server via fetch
    fetch('./system/update_menu2.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: bodyData
    })
    .then(response => response.text())
    .then(data => {
        console.log('Response:', data);
        window.location.href = window.location.pathname; // refresh halaman
    })
    .catch(error => console.error('Error:', error));
}
</script>