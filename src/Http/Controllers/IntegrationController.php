<?php

namespace Selomic\EcomBridge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Selomic\EcomBridge\EcomBridgeManager;

class IntegrationController extends Controller
{
    public function __construct(protected EcomBridgeManager $manager) {}

    public function index(string $source, string $className, Request $request)
    {
        $list = $this->manager->driver($source,$className)->list($request->all());
        return response()->json(array_map(fn($d) => $d->toArray(), $list));
    }

    public function store(string $source, string $className, Request $request)
    {
        $dto = $this->manager->driver($source,$className)->store($request->all());
        return response()->json($dto->toArray(), 201);
    }

    public function show(string $source, string $className, string $id)
    {
        $dto = $this->manager->driver($source,$className)->retrieve($id);
        return response()->json($dto->toArray());
    }

    public function update(string $source, string $className, string $id, Request $request)
    {
        $dto = $this->manager->driver($source,$className)->update($id, $request->all());
        return response()->json($dto->toArray());
    }

    public function destroy(string $source, string $className, string $id)
    {
        $ok = $this->manager->driver($source,$className)->delete($id);
        return response()->json(['deleted' => $ok]);
    }
}
