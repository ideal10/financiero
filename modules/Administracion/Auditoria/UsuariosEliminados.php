<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Identity\User;
use Illuminate\Database\Connection;
use Modules\Administracion\Usuario\UsuarioRecorder;

/**
 * Quiénes eran los usuarios que ya no existen. `auditoria` solo guarda el
 * código de quien hizo cada acción; el nombre se toma del registro que dejó
 * su eliminación, que se escribe en la misma transacción.
 */
final class UsuariosEliminados
{
    /** @var array<int, User>|null */
    private ?array $users = null;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * De quien se eliminó antes de que se guardara su código solo se sabe el
     * número: "Usuario 9".
     *
     * @param  list<int>  $ids  de usuarios que ya no existen
     * @return array<int, User> por id; sin perfil propio (roleId 0). El 0 no es de nadie.
     */
    public function byLocalIds(array $ids): array
    {
        $found = [];
        foreach ($ids as $id) {
            if ($id > 0) {
                $found[$id] = $this->all()[$id] ?? new User($id, '', '', "Usuario {$id}", null, null, 0, null, false);
            }
        }

        return $found;
    }

    /**
     * @return array<int, User>
     */
    private function all(): array
    {
        if ($this->users !== null) {
            return $this->users;
        }
        $this->users = [];
        $details = $this->db->table('auditoria')->where('nombre_funcion', UsuarioRecorder::AUDIT_FUNCTION)->where('accion', 'eliminar')->orderBy('id')->pluck('detalle');
        foreach ($details as $detail) {
            $data = [];
            foreach (DetalleAuditoria::fromJson((string) $detail)->header as $pair) {
                $data[$pair[0]] = $pair[1] ?? '';
            }
            $id = (int) ($data[UsuarioRecorder::CODE] ?? 0);
            if ($id > 0) {
                $document = $data['Documento'] ?? '';
                $this->users[$id] = new User($id, $document, $data['Usuario'] ?? '', ($data['Nombre'] ?? '')." ({$document}, eliminado)", null, null, 0, $data['Perfil'] ?? '', false);
            }
        }

        return $this->users;
    }
}
