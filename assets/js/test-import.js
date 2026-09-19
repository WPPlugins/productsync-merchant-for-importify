        (function(){
            var btn = document.getElementById('importify_run_test');
            btn.addEventListener('click', function(){
                var payload = document.getElementById('importify_test_json').value;
                if (!payload) {
                    alert('Paste a JSON payload first');
                    return;
                }
                var output = document.getElementById('importify_test_output');
                output.textContent = 'Running...';
                var data = new FormData();
                data.append('action', 'importify_merchant_run_test_import');
                data.append('nonce', importifyMerchant.nonce);
                data.append('product_json', payload);
                fetch(ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
                .then(function(j){ output.textContent = JSON.stringify(j, null, 2); })
                .catch(function(e){ output.textContent = 'Error: '+e; });
            });
        })();