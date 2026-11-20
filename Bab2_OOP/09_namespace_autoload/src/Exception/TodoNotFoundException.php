<?php

declare(strict_types=1);

namespace App\Exception;

class TodoNotFoundException extends TodoException {
    public function __construct(
        public readonly int $id,
    ){
        parent::__construct("Todo id $id tidak ditemukan.");
    }
}