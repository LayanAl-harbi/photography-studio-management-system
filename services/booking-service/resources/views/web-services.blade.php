<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Atelier Frame | Web Services</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #f8f5f0;
            color: #463a35;
        }

        .navbar {
            background-color: #dce6ed;
            border-bottom: 1px solid #463a35;
        }

        .navbar-brand {
            color: #463a35;
            letter-spacing: 3px;
            font-weight: bold;
        }

        .card {
            border: 1px solid #ded8d1;
            border-radius: 12px;
            background-color: #ffffff;
        }

        .btn-primary {
            background-color: #463a35;
            border-color: #463a35;
        }

        .btn-primary:hover {
            background-color: #302824;
            border-color: #302824;
        }

        pre {
            background-color: #f5f5f5;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid #ded8d1;
            min-height: 220px;
            max-height: 450px;
            overflow: auto;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            font-size: 13px;
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="container">
        <span class="navbar-brand">ATELIER FRAME</span>

        <a href="/" class="btn btn-outline-dark">
            Back to Home
        </a>
    </div>
</nav>

<main class="container py-5">

    <div class="text-center mb-5">
        <h2>Web Services Demonstration</h2>

        <p class="text-muted">
            Retrieve photography packages using REST and SOAP web services.
        </p>
    </div>

    <div class="row g-4">

        <div class="col-lg-6">

            <div class="card h-100 shadow-sm">

                <div class="card-body p-4">

                    <h4>RESTful API</h4>

                    <p class="text-muted">
                        GET /api/packages
                    </p>

                    <p>Data Format: JSON</p>

                    <button class="btn btn-primary"
                            onclick="getRest()">
                        Send REST Request
                    </button>

                    <h6 class="mt-4">JSON Response</h6>

                    <pre id="restResult" aria-live="polite">Waiting for request...</pre>

                </div>
            </div>
        </div>

        <div class="col-lg-6">

            <div class="card h-100 shadow-sm">

                <div class="card-body p-4">

                    <h4>SOAP Web Service</h4>

                    <p class="text-muted">
                        POST /api/soap
                    </p>

                    <p>Data Format: XML</p>

                    <button class="btn btn-primary"
                            onclick="getSoap()">
                        Send SOAP Request
                    </button>

                    <h6 class="mt-4">XML Response</h6>

                    <pre id="soapResult" aria-live="polite">Waiting for request...</pre>

                </div>
            </div>
        </div>

    </div>

</main>

<script>
    async function getRest() {

        const output = document.getElementById('restResult');

        output.textContent = 'Loading...';

        try {

            const response = await fetch('/api/packages', {
                headers: {
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            output.textContent =
                'HTTP Status: ' + response.status + '\n\n' +
                JSON.stringify(data, null, 2);

        } catch (error) {

            output.textContent = 'Error: ' + error.message;

        }
    }

    async function getSoap() {

        const output = document.getElementById('soapResult');

        output.textContent = 'Loading...';

        const xml = `<?xml version="1.0" encoding="UTF-8"?>
<soap:Envelope
    xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"
    xmlns:af="urn:atelier-frame">
    <soap:Body>
        <af:getPackages/>
    </soap:Body>
</soap:Envelope>`;

        try {

            const response = await fetch('/api/soap', {
                method: 'POST',
                headers: {
                    'Content-Type': 'text/xml; charset=UTF-8',
                    'SOAPAction': '"urn:atelier-frame#getPackages"'
                },
                body: xml
            });

            const data = await response.text();

            output.textContent =
                'HTTP Status: ' + response.status + '\n\n' +
                data;

        } catch (error) {

            output.textContent = 'Error: ' + error.message;

        }
    }
</script>

</body>
</html>
