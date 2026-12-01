<?php
// Display name of a province: the PSGC list writes "Surigao Del Norte", "Davao De Oro"; pages use
// the usual spelling with lowercase del / de / y.
return fn (string $p): string => preg_replace_callback('~ (Del|De|Y) ~', fn ($m) => strtolower($m[0]), trim($p));
