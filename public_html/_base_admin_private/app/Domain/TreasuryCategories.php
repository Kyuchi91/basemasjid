<?php

namespace App\Domain;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TreasuryCategories
{
    public static function query(): Builder
    {
        return DB::table('treasury_categories')
            ->join('accounts', 'accounts.code', '=', 'treasury_categories.account_code');
    }

    public static function withDocument(Builder $query, string $documentTable): Builder
    {
        return $query
            ->leftJoin('document_treasury_categories as document_category', 'document_category.document_id', '=', $documentTable.'.id')
            ->leftJoin('treasury_categories as treasury_category', 'treasury_category.id', '=', 'document_category.category_id');
    }

    public static function lookup(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
