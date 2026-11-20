<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Todo;

interface TodoRepository {
    /** @return Todo[] */
    public function getList() : array;
    public function getDetail(int $id) : Todo;
    public function save(Todo $todo) : void;
    public function delete(int $id) : void;

}