(function(){
    const startButton = document.getElementById('wpbs-start-scan');
    const video = document.getElementById('wpbs-video');
    const resultInput = document.getElementById('wpbs-barcode');
    const resultDisplay = document.getElementById('wpbs-result');
    const form = document.getElementById('wpbs-form');

    let codeReader;

    function startScanner(){
        if (typeof ZXing === 'undefined') {
            resultDisplay.textContent = 'Barcode library failed to load.';
            return;
        }
        if (!codeReader) {
            codeReader = new ZXing.BrowserMultiFormatReader();
        }
        codeReader.decodeFromVideoDevice(null, video, (result, err) => {
            if (result) {
                resultInput.value = result.text;
                resultDisplay.textContent = 'Scanned: ' + result.text;
                codeReader.reset();
            }
            if (err && !(err instanceof ZXing.NotFoundException)) {
                console.error(err);
                resultDisplay.textContent = 'Error: ' + err;
            }
        });
    }

    if (startButton) {
        startButton.addEventListener('click', startScanner);
    }

    if (form) {
        form.addEventListener('submit', function(e){
            e.preventDefault();
            const formData = new FormData(form);
            formData.append('action', 'wpbs_submit_barcode');
            formData.append('nonce', wpbs.nonce);

            fetch(wpbs.ajax_url, {
                method: 'POST',
                body: formData
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    alert('Post created with ID ' + data.data.post_id);
                    form.reset();
                    resultDisplay.textContent = '';
                } else {
                    alert('Error: ' + data.data);
                }
            });
        });
    }
})();
