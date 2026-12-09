<?php

final class SesionPostgres implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $bloqueada = null;

    public function __construct(private PDO $pdo, private int $duracion) {}

    public function open(string $path, string $name): bool { return true; }

    public function close(): bool
    {
        if ($this->bloqueada !== null) {
            $this->pdo->prepare('SELECT pg_advisory_unlock(hashtextextended(CAST(? AS text), 4382))')->execute([$this->bloqueada]);
            $this->bloqueada = null;
        }
        return true;
    }

    private function bloquear(string $id): void
    {
        if ($this->bloqueada === $id) return;
        $this->close();
        $this->pdo->prepare('SELECT pg_advisory_lock(hashtextextended(CAST(? AS text), 4382))')->execute([$id]);
        $this->bloqueada = $id;
    }

    public function validateId(string $id): bool
    {
        $this->bloquear($id);
        $consulta = $this->pdo->prepare('SELECT 1 FROM facepaw.sesiones_web WHERE id = ? AND vence_en > ?');
        $consulta->execute([$id, time()]);
        $valida = $consulta->fetchColumn() !== false;
        if (!$valida) $this->close();
        return $valida;
    }

    public function read(string $id): string|false
    {
        $this->bloquear($id);
        $consulta = $this->pdo->prepare('SELECT contenido FROM facepaw.sesiones_web WHERE id = ? AND vence_en > ?');
        $consulta->execute([$id, time()]);
        $contenido = $consulta->fetchColumn();
        return $contenido === false ? '' : base64_decode($contenido, true);
    }

    public function write(string $id, string $data): bool
    {
        $this->bloquear($id);
        return $this->pdo->prepare('INSERT INTO facepaw.sesiones_web (id, contenido, vence_en) VALUES (?, ?, ?)
            ON CONFLICT (id) DO UPDATE SET contenido = EXCLUDED.contenido, vence_en = EXCLUDED.vence_en')
            ->execute([$id, base64_encode($data), time() + $this->duracion]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $this->bloquear($id);
        return $this->pdo->prepare('DELETE FROM facepaw.sesiones_web WHERE id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $consulta = $this->pdo->prepare('DELETE FROM facepaw.sesiones_web WHERE id IN
            (SELECT id FROM facepaw.sesiones_web WHERE vence_en <= ? ORDER BY vence_en LIMIT 500 FOR UPDATE SKIP LOCKED)');
        $consulta->execute([time()]);
        return $consulta->rowCount();
    }
}
