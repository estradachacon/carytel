<?php

namespace App\Controllers;

use App\Models\FavoriteClientModel;

/** Mantenimiento de clientes institucionales "favoritos" (solo el nombre). */
class FavoriteClientController extends BaseController
{
    protected FavoriteClientModel $clients;

    public function __construct()
    {
        $this->clients = new FavoriteClientModel();
    }

    public function index()
    {
        $chk = requerirPermiso('ver_clientes_favoritos');
        if ($chk !== true) {
            return $chk;
        }

        return view('favorite_clients/index', [
            'clients' => $this->clients->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function save()
    {
        $id = (int) $this->request->getPost('id');
        if (!tienePermiso($id > 0 ? 'editar_clientes_favoritos' : 'crear_clientes_favoritos')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $name = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('name'))), 0, 150);
        if ($name === '') {
            return $this->jsonError('Escribe el nombre del cliente.');
        }
        if ($id > 0 && !$this->clients->find($id)) {
            return $this->jsonError('Cliente no encontrado.', 404);
        }

        $dup = $this->clients->where('LOWER(name)', mb_strtolower($name))->where('id !=', $id)->first();
        if ($dup) {
            return $this->jsonError('Ese cliente ya está en la lista.');
        }

        if ($id > 0) {
            $this->clients->update($id, ['name' => $name]);
        } else {
            $id = $this->clients->insert(['name' => $name]);
        }

        registrar_bitacora('Cliente favorito guardado', 'Clientes favoritos', "Cliente favorito #{$id}: {$name}.", session()->get('user_id'));

        return $this->response->setJSON(['status' => 'success', 'message' => 'Guardado.', 'id' => $id, 'name' => $name]);
    }

    public function delete()
    {
        if (!tienePermiso('eliminar_clientes_favoritos')) {
            return $this->jsonError('No tienes permiso para eliminar.', 403);
        }

        $id     = (int) $this->request->getPost('id');
        $client = $id > 0 ? $this->clients->find($id) : null;
        if (!$client) {
            return $this->jsonError('Cliente no encontrado.', 404);
        }

        $this->clients->delete($id);
        registrar_bitacora('Cliente favorito eliminado', 'Clientes favoritos', "Cliente favorito #{$id}: {$client->name}.", session()->get('user_id'));

        return $this->response->setJSON(['status' => 'success', 'message' => 'Eliminado.']);
    }

    private function jsonError(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => 'error', 'message' => $message]);
    }
}
