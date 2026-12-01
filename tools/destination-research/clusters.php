<?php
// Province name => the site's destination cluster (DestinationsController::clusterMetadata keys).
return function (string $prov): string {
    $own = [
        'Batangas' => 'batangas', 'Cavite' => 'cavite', 'Laguna' => 'laguna', 'Quezon' => 'quezon', 'Rizal' => 'rizal',
        'Pampanga' => 'pampanga', 'Bulacan' => 'bulacan', 'Metro Manila' => 'metro-manila',
        'Palawan' => 'palawan', 'Occidental Mindoro' => 'palawan', 'Oriental Mindoro' => 'palawan', 'Marinduque' => 'palawan', 'Romblon' => 'palawan',
        'Albay' => 'bicol', 'Camarines Norte' => 'bicol', 'Camarines Sur' => 'bicol', 'Catanduanes' => 'bicol', 'Masbate' => 'bicol', 'Sorsogon' => 'bicol',
    ];
    $visayas = ['Aklan', 'Antique', 'Capiz', 'Guimaras', 'Iloilo', 'Negros Occidental', 'Negros Oriental', 'Bohol', 'Cebu', 'Siquijor', 'Biliran', 'Eastern Samar', 'Leyte', 'Northern Samar', 'Samar', 'Southern Leyte'];
    $north = ['Ilocos Norte', 'Ilocos Sur', 'La Union', 'Pangasinan', 'Batanes', 'Cagayan', 'Isabela', 'Nueva Vizcaya', 'Quirino', 'Abra', 'Apayao', 'Benguet', 'Ifugao', 'Kalinga', 'Mountain Province', 'Aurora', 'Bataan', 'Nueva Ecija', 'Tarlac', 'Zambales'];
    if (isset($own[$prov])) return $own[$prov];
    if (in_array($prov, $visayas, true)) return 'visayas';
    if (in_array($prov, $north, true)) return 'north-luzon';
    return 'mindanao';
};
