<?php

/**
 * Wrapper for PDO Sqlite database
 */
class Database {
    private $db;

    public function __construct(string $path) {
        $this->db = new PDO("sqlite:$path");
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function Execute(string $sql): void {
        $this->db->exec($sql);
    }

    public function Fetch(string $sql): array {
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        public function Create(string $table, array $data): int {
        $fields = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $this->db->prepare("INSERT INTO {$table} ({$fields}) VALUES ({$marks})");
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function Read(string $table, string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function Update(string $table, string $id, array $data): bool {
        $fields = [];
        foreach (array_keys($data) as $key) {
            $fields[] = "{$key} = ?";
        }
        $fields = implode(', ', $fields);
        $stmt = $this->db->prepare("UPDATE {$table} SET {$fields} WHERE id = ?");
        $stmt->execute([...array_values($data), $id]);
        return $stmt->rowCount() > 0;
    }

    public function Delete(string $table, string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function Count(string $table): int {
        $sql = "SELECT COUNT(*) AS cnt FROM {$table}";
        $data = $this->Fetch($sql);
        return (int) $data[0]['cnt'];
    }
}