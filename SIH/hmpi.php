<?php
if (isset($_POST['standard']) && isset($_FILES['csv_file'])) {

    $file = $_FILES['csv_file']['tmp_name'];
    $standard = $_POST['standard'];

    // HMPI standard values
    $standards = [
        'WHO' => [
            'Lead' => 0.01,
            'Cadmium' => 0.003,
            'Mercury' => 0.001,
            'Arsenic' => 0.01
        ],
        'BIS' => [
            'Lead' => 0.05,
            'Cadmium' => 0.01,
            'Mercury' => 0.001,
            'Arsenic' => 0.01
        ]
    ];

    $standard_values = $standards[$standard];

    // Aliases for metals
    $aliases = [
        'pb' => 'Lead', 'lead' => 'Lead',
        'cd' => 'Cadmium', 'cadmium' => 'Cadmium',
        'hg' => 'Mercury', 'mercury' => 'Mercury',
        'as' => 'Arsenic', 'arsenic' => 'Arsenic'
    ];

    // Read CSV
    $csv_data = array_map('str_getcsv', file($file));
    $header = array_map('trim', $csv_data[0]);
    $heavy_metal_cols = [];
    $matched = [];
    $ignored = [];
    $location_index = null;

    foreach ($header as $index => $col_name) {
        $normalized = strtolower(trim(strtok($col_name, " (/[")));

        if (in_array($normalized, ['location', 'place', 'area', 'site'])) {
            $location_index = $index;
        }

        if (isset($aliases[$normalized])) {
            $metal_name = $aliases[$normalized];
            if (isset($standard_values[$metal_name])) {
                $heavy_metal_cols[$index] = $metal_name;
                $matched[] = "$col_name → $metal_name";
            }
        } else {
            $ignored[] = $col_name;
        }
    }

    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
      <meta charset='UTF-8'>
      <title>HMPI Results - {$standard} Standards</title>
      <style>
        body {
          margin: 0;
          padding: 0;
          min-height: 100vh;
          background-color: #e3f2fd; /* soft blue background */
          background-image: url('https://jalshakti-dowr.gov.in/sites/default/files/inline-images/emblem.png');
          background-repeat: no-repeat;
          background-position: top center;
          background-size: 120px;
          display: flex;
          justify-content: center;
          align-items: center;
        }

        .content {
          background: rgba(255, 255, 255, 0.95);
          border-radius: 12px;
          box-shadow: 0 4px 15px rgba(0,0,0,0.2);
          padding: 30px 50px;
          width: 80%;
          max-width: 900px;
          text-align: center;
        }

        h2 {
          color: #0d47a1;
          margin-bottom: 15px;
        }

        h3 {
          color: #2e7d32;
          margin-top: 20px;
        }

        table {
          border-collapse: collapse;
          width: 80%;
          margin: 20px auto;
        }

        th, td {
          border: 1px solid #1d1010ff;
          padding: 8px;
          text-align: center;
        }

        th {
          background: #f36f2b;
          color: white;
        }

        ul {
          list-style: none;
          padding: 0;
          margin: 0;
        }

        ul li {
          margin: 3px 0;
        }

        .footer-note {
          margin-top: 25px;
          font-size: 13px;
          color: #555;
        }
      </style>
    </head>
    <body>
      <div class='content'>
        <h2>HMPI Results ({$standard} Standards)</h2>

        <h3>✅ Matched Heavy Metal Columns:</h3>
        <ul>";
        foreach ($matched as $m) echo "<li>$m</li>";
    echo "</ul>";

    echo "<h3>❌ Ignored Columns:</h3><ul>";
        foreach ($ignored as $ig) echo "<li>$ig</li>";
    echo "</ul>";

    echo "<table>
            <tr><th>Location</th><th>HMPI</th></tr>";

    for ($i = 1; $i < count($csv_data); $i++) {
        $row = $csv_data[$i];
        $sum_QW = 0;
        $sum_W = 0;

        foreach ($heavy_metal_cols as $col_index => $metal) {
            $Mi = floatval($row[$col_index]);
            $Si = $standard_values[$metal];
            $Qi = ($Si > 0) ? ($Mi / $Si) * 100 : 0;
            $Wi = 1;
            $sum_QW += $Qi * $Wi;
            $sum_W += $Wi;
        }

        $hmpi = ($sum_W > 0) ? ($sum_QW / $sum_W) : 0;
        $location = ($location_index !== null && !empty($row[$location_index])) ? htmlspecialchars($row[$location_index]) : "Sample $i";

        // Determine row color based on HMPI
        $rounded_hmpi = round($hmpi, 2);
        if ($rounded_hmpi <= 15) {
            $row_color = "#a8e6a3"; // 🟩 Safe
        } elseif ($rounded_hmpi <= 100) {
            $row_color = "#ffc68f"; // 🟧 Moderately Polluted
        } else {
            $row_color = "#f28b82"; // 🟥 Highly Polluted / Unsafe
        }

        echo "<tr style='background-color: {$row_color};'><td>{$location}</td><td>{$rounded_hmpi}</td></tr>";
    }

    echo "</table>
        <div class='footer-note'>Water Quality Analysis | Ministry of Jal Shakti (Govt. of India)</div>
      </div>
    </body>
    </html>";

} else {
    echo "Please upload CSV and select standard!";
}
?>
