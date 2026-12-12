<div class="encabezado">
    <h1>Clientes</h1>
    <form method="get" action="/panel/clientes" class="buscador">
        <input type="search" name="q" value="<?= e($buscar) ?>" placeholder="Buscar por nombre, correo o teléfono" aria-label="Buscar cliente">
    </form>
</div>
<p class="detalle">Se guardan solos cuando alguien reserva. La próxima vez que reserven desde el mismo dispositivo, sus datos aparecen listos.</p>
<?php if (!$clientes): ?>
    <p><?= $buscar !== '' ? 'No hay clientes que coincidan.' : 'Todavía no tienes clientes.' ?></p>
<?php else: ?>
    <table class="tabla">
        <thead><tr><th>Cliente</th><th>Contacto</th><th>Visitas</th><th>Tarjeta</th></tr></thead>
        <tbody>
        <?php foreach ($clientes as $c): ?>
            <tr>
                <td><a href="/panel/clientes/<?= e($c['id']) ?>"><?= e($c['nombre']) ?></a></td>
                <td class="detalle"><?= e($c['correo']) ?><?= $c['telefono'] ? '<br>' . e($c['telefono']) : '' ?></td>
                <td><?= e($c['visitas']) ?></td>
                <td><?= $c['tarjeta_codigo'] ? e($c['sellos']) . ' de ' . e($negocio['sellos_meta']) . ' sellos' : '<span class="detalle">Aún no viene</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
