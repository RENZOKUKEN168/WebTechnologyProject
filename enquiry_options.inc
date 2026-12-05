<?php
// Plant choices for the enquiry form: family => genus => species.
// "other" is also allowed at every level.
$enquiryPlants = [
    "Dipterocarpaceae" => [
        "Vatica" => ["Vatica borneensis", "Vatica flavida"],
        "Dipterocarpus" => ["Dipterocarpus alatus", "Dipterocarpus grandiflorus"],
    ],
    "Lauraceae" => [
        "Actinodaphne" => ["Actinodaphne mushaensis", "Actinodaphne wightiana"],
        "Endiandra" => ["Endiandra sieberi", "Endiandra discolor"],
    ],
    "Burseraceae" => [
        "Canarium" => ["Canarium album", "Canarium australasicum"],
        "Dacryodes" => ["Dacryodes excelsa", "Dacryodes rostrata"],
    ],
    "Myristicaceae" => [
        "Horsfieldia" => ["Horsfieldia irya", "Horsfieldia superba"],
        "Knema" => ["Knema attenuata", "Knema conferta"],
    ],
];

// Genera a family may have, and species a genus may have (plus "other").
function enquiryGeneraFor(array $plants, string $family): array
{
    return array_merge(array_keys($plants[$family] ?? []), ["other"]);
}

function enquirySpeciesFor(array $plants, string $family, string $genus): array
{
    return array_merge($plants[$family][$genus] ?? [], ["other"]);
}
?>
