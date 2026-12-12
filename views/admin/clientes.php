<div class="encabezado">
    <div>
        <h1>Clientes</h1>
        <p class="detalle">Se guardan solos cuando alguien reserva. La próxima vez, desde el mismo dispositivo, sus datos aparecen listos.</p>
    </div>
    <form method="get" action="/panel/clientes" class="buscador">
        <input type="search" name="q" value="<?= e($buscar) ?>" placeholder="Buscar por nombre, correo o teléfono" aria-label="Buscar cliente">
    </form>
</div>
<?php if (!$clientes): ?>
    <div class="tarjeta vacio"><p><?= $buscar !== '' ? 'No hay clientes que coincidan.' : 'Todavía no tienes clientes. Aparecerán aquí con su primera reserva.' ?></p></div>
<?php else: ?>
    <div class="tabla-envoltorio">
        <table class="tabla">
            <thead><tr><th>Cliente</th><th>Contacto</th><th>Visitas</th><?php if ($negocio['tarjeta_activa'] === '1'): ?><th>Tarjeta</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td><span class="con-avatar"><span class="avatar chico"><?= e(inicial($c['nombre'])) ?></span><a href="/panel/clientes/<?= e($c['id']) ?>"><?= e($c['nombre']) ?></a></span></td>
                    <td class="detalle"><?= e($c['correo']) ?><?= $c['telefono'] ? '<br>' . e($c['telefono']) : '' ?></td>
                    <td><?= e($c['visitas']) ?></td>
                    <?php if ($negocio['tarjeta_activa'] === '1'): ?>
                        <td><?= $c['tarjeta_codigo'] ? '<span class="etiqueta acento">' . e($c['sellos']) . ' de ' . e($negocio['sellos_meta']) . ' sellos</span>' : '<span class="detalle">Aún no viene</span>' ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
