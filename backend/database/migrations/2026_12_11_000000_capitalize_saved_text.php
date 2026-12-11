<?php

use App\Models\Child;
use App\Models\DomainObservation;
use App\Models\DomainResult;
use App\Models\Guardian;
use App\Models\Teacher;
use Illuminate\Database\Migrations\Migration;

/*
 * Names, addresses and notes are now saved with consistent capital letters (the models' Capitalized casts). Save the
 * existing rows again, archived ones included, so they get them too. Their "last updated" dates stay the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = [Teacher::query(), Guardian::query(), Child::query(), DomainObservation::query(), DomainResult::whereNotNull('comments')];
        foreach ($tables as $rows) {
            $rows->withTrashed()->each(function ($row) {
                $row->timestamps = false;
                $row->fill($row->getAttributes())->saveQuietly();
            });
        }
    }

    public function down(): void
    {
        // Nothing to undo: how the text was typed before isn't kept.
    }
};
