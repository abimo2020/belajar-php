<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\TodoNotFoundException;
use App\Model\Todo;

class TodoRepositoryInMemory implements TodoRepository {
    /** @var Todo[] */
    private array $todo = [];

    public function getList(): array
    {
        return array_values($this->todo);
    }

    public function getDetail(int $id): Todo
    {
        return $this->todo[$id] ?? throw new TodoNotFoundException($id);
    }

    public function save(Todo $todo) : void {
        $this->todo[$todo->id] = $todo;
    }

    public function delete(int $id): void
    {
        $this->getDetail($id);
        unset($this->todo[$id]);
    }
}