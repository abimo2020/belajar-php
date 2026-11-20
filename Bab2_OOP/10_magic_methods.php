<?php

declare(strict_types=1);

// 1. __toString: dipanggil saat object diperlakukan sebagai string
class Todo {
    public function __construct(
        public readonly int $id,
        private string $title,
        private bool $isDone = false,
    ){}

    public function __toString() : string
    {
        $mark = $this->isDone? "[x]":"[ ]";
        return "{$this->id}. $mark {$this->title}";
    }
}

$todo = new Todo(1, "Todolist");
echo $todo . PHP_EOL;
echo "Todo $todo" . PHP_EOL;
var_dump($todo instanceof Stringable);

// 2. __invoke: object bisa diperlakukan sebagai fungsi
class Multiplier{
    public function __construct(
        private int $factor,
    )
    {
    }

    public function __invoke(int $number) : int
    {
        return $number * $this->factor;
    }
}

$kali2 = new Multiplier(2);
echo $kali2(3) . PHP_EOL;
print_r(array_map($kali2,[1,2,3]));

// 3. __get, __set, __isset, __unset: menangani akses property yang tidak ada / tidak boleh diakses
class Setting {
    private array $data = [];

    public function __get(string $name) : mixed {
        return $this->data[$name] ?? null;
    }

    public function __set(string $name, mixed $value) : void {
        $this->data[$name] = $value;
    }

    public function __isset(string $name) : bool
    {
        return isset($this->data[$name]);
    }

    public function __unset(string $name) : void {
        unset($this->data[$name]);
    }
}

$sett = new Setting();
$sett->theme = "dark";
echo $sett->theme . PHP_EOL;
var_dump(isset($sett->theme));
unset($sett->theme);
var_dump(isset($sett->theme));

// 4. __call, __callStatic: menangani method yang tidak ada
class Profile{
    public function __construct(
        private array $data,
    ){}

    public function __call(string $name, array $argument) : mixed {
        if (str_starts_with($name,"get")){
            $key = lcfirst(substr($name,3)); // getName -> name
            return $this->data[$key] ?? null;
        }

        throw new BadMethodCallException("Method $name() tidak ada");
    }

    public static function __callStatic(string $name, array $arguments) : string
    {
        return "[" . strtoupper($name) . "]" . ($arguments[0] ?? "");
    }
}

$profile = new Profile(["name"=>"Bomi", "city"=>"Bobob"]);
echo $profile->getName() . PHP_EOL;
echo $profile->getCity() . PHP_EOL;
echo Profile::info("Starting..") . PHP_EOL;

try {
    $profile->deleteAll();
}catch(BadMethodCallException $e){
    echo $e->getMessage() . PHP_EOL;
}

// 5. __clone: dipanggil saat object disalin dengan "clone"

class Writer {
    public string $name = "";
}

class Document {
    public function __construct(
        public string $title,
        public Writer $writer,
    ){

    }

    public function __clone() : void {
        $this->writer = clone $this->writer;
    }
}

$writer = new Writer();
$writer->name = "Bomi";

$ori = new Document("Laporan",$writer);
$copy = clone $ori;
$copy->title = "Laporan copy";
$copy->writer->name = "Bodi";

echo $ori->title . " " . $ori->writer->name . PHP_EOL;
echo $copy->title . " " . $copy->writer->name . PHP_EOL;
// jika method __clone dihapus, maka $ori akan menyesuaikan dengan $copy

// 6. __destruct: dipanggil saat object dihancurkan
class Connection {
    public function __construct(
        private string $name,
    ){
        echo "Koneksi $name dibuka" . PHP_EOL;
    }

    public function __destruct()
    {
        echo "Koneksi {$this->name} ditutup. " . PHP_EOL;
    }
}

$koneksi = new Connection("A");
unset($koneksi); // __destruct jalan
$koneksi2 = new Connection("N"); // __destruct jalan ketika diakhir script

// 7. JsonSerializable: untuk pasangan json_encode (bukan magic methods karena tidak ada "__")
class TodoJson implements JsonSerializable{
    public function __construct(
        private int $id,
        private string $title,
        private bool $isDone = false,
    )
    {
    }

    #[Override]
    public function jsonSerialize(): array
    {
        return [
            "id" => $this->id,
            "title" =>$this->title,
            "isDone" => $this->isDone,
        ];
    }
}

$list = [new TodoJson(1,"Belajar"), new TodoJson(2, "Kenapa nyak",true)];

echo json_encode($list,JSON_PRETTY_PRINT) . PHP_EOL;

// 8. Constanta ajaib, terisi otomatis oleh PHP
class Tracker {
    public function log() : void {
        echo __CLASS__ . " | " . __FUNCTION__ . " | " . __METHOD__ . PHP_EOL;
        echo "Baris " . __LINE__ ." di " . basename(__FILE__) . PHP_EOL;
    }
}

(new Tracker)->log();

