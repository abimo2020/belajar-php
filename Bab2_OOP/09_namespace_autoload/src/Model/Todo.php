<?php

declare(strict_types=1);

namespace App\Model;

use InvalidArgumentException; // class bawaan PHP ada di namespace global

class Todo {
    public function __construct(
        public readonly int $id,
        private string $title,
        private StatusTodo $status = StatusTodo::Unfinished
    ){
        $title = trim($title);
        if ($title === ""){
            throw new InvalidArgumentException("Judul tidak boleh kosong.");
        }
        $this->title = $title;
    }

    public function markDone() : void {
        $this->status = StatusTodo::Finished;
    }

    public function show() : string {
        return "{$this->id}. {$this->status->getMark()} {$this->title}";
    }
}