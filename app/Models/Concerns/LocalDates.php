<?php
namespace App\Models\Concerns;

trait LocalDates
{
    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i');
    }
}