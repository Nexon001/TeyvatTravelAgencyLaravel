<?php

namespace App\Models\Concerns;

/**
 * Keep the website's existing form and view names working with the ERD columns.
 * Query-builder expressions must use the database column names.
 */
trait MapsLegacyAttributes
{
    public function getAttribute($key)
    {
        return parent::getAttribute($this->legacyColumns[$key] ?? $key);
    }

    public function setAttribute($key, $value)
    {
        return parent::setAttribute($this->legacyColumns[$key] ?? $key, $value);
    }
}
