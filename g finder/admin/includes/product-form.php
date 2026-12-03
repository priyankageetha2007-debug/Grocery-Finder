<?php
/** Validate product form values before writing to the catalog. */
function readProductForm(array $input, array $categories): array {
    $values = [];
    foreach (['name', 'description', 'aisle_number', 'section_name', 'shelf_number'] as $field) {
        $values[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
    }

    $values['category_id'] = filter_var($input['category_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $values['price'] = filter_var($input['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $values['stock_quantity'] = filter_var($input['stock_quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);

    $validCategory = in_array($values['category_id'], array_map('intval', array_column($categories, 'id')), true);
    // Match character limits in the UTF-8 database, including non-ASCII names.
    $validText = preg_match('/\A.{1,150}\z/us', $values['name']) === 1
        && preg_match('/\A.{1,20}\z/us', $values['aisle_number']) === 1
        && preg_match('/\A.{1,50}\z/us', $values['section_name']) === 1
        && preg_match('/\A.{1,50}\z/us', $values['shelf_number']) === 1;

    $valid = $validCategory && $validText && $values['price'] !== false
        && is_finite($values['price']) && $values['price'] >= 0.01 && $values['price'] <= 99999999.99
        && $values['stock_quantity'] !== false;

    return [$values, $valid];
}
