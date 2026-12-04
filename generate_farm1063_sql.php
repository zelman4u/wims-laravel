<?php

declare(strict_types=1);

$source = 'C:\\Users\\GREAT\\Desktop\\Vitarich\\Breeder\\for upload\\farm1063.csv';
$target = __DIR__ . DIRECTORY_SEPARATOR . 'farm1063_insert.sql';

$handle = fopen($source, 'rb');
if ($handle === false) {
    throw new RuntimeException("Unable to open {$source}");
}

$columns = fgetcsv($handle);
if ($columns === false) {
    throw new RuntimeException('CSV is empty.');
}

$numeric = array_flip([
    'growingid', 'day', 'farmid', 'buildingid', 'penid',
    'male_mortality', 'male_feedtype_id', 'male_feed_consumption', 'male_body_weight',
    'female_mortality', 'female_feedtype_id', 'female_feed_consumption', 'female_body_weight',
    'placementid', 'age_week', 'age_day',
]);
$dateOnly = ['date' => true];
$dateTime = ['created_at' => true, 'updated_at' => true];
$rows = [];

while (($values = fgetcsv($handle)) !== false) {
    if (count($values) !== count($columns)) {
        throw new RuntimeException('CSV row has an unexpected column count.');
    }

    $sqlValues = [];
    foreach ($columns as $index => $column) {
        $value = trim($values[$index]);
        if ($value === '' || strcasecmp($value, 'NULL') === 0) {
            $sqlValues[] = 'NULL';
        } elseif (isset($numeric[$column])) {
            if (!is_numeric($value)) {
                throw new RuntimeException("Non-numeric value '{$value}' in {$column}.");
            }
            $sqlValues[] = $value;
        } elseif (isset($dateOnly[$column])) {
            $sqlValues[] = "CONVERT(date, '" . date('Y-m-d', strtotime($value)) . "', 23)";
        } elseif (isset($dateTime[$column])) {
            $sqlValues[] = "CONVERT(datetime2(3), '" . str_replace(' ', 'T', $value) . "', 126)";
        } else {
            $sqlValues[] = "N'" . str_replace("'", "''", $value) . "'";
        }
    }
    $rows[] = '    (' . implode(', ', $sqlValues) . ')';
}
fclose($handle);

$quotedColumns = implode(', ', array_map(static fn(string $c): string => "[{$c}]", $columns));
$sql = "USE [farmbreeder_staging];\nSET NOCOUNT ON;\nSET XACT_ABORT ON;\n\nBEGIN TRY\n    BEGIN TRANSACTION;\n\n    -- growingid values are supplied by the CSV. Remove IDENTITY_INSERT lines if it is not an identity column.\n    SET IDENTITY_INSERT [dbo].[growing] ON;\n\n    INSERT INTO [dbo].[growing] ({$quotedColumns})\n    VALUES\n";
$sql .= implode(",\n", $rows) . ";\n\n";
$sql .= "    SET IDENTITY_INSERT [dbo].[growing] OFF;\n    COMMIT TRANSACTION;\nEND TRY\nBEGIN CATCH\n    IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;\n    BEGIN TRY\n        SET IDENTITY_INSERT [dbo].[growing] OFF;\n    END TRY\n    BEGIN CATCH\n    END CATCH;\n    THROW;\nEND CATCH;\n";

if (file_put_contents($target, $sql) === false) {
    throw new RuntimeException("Unable to write {$target}");
}

echo count($rows) . " rows written to {$target}\n";
