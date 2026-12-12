# Tablas de registro (PostgreSQL / Supabase)

Se crean una vez por proyecto con una migración nueva (riesgo 🔴: la aprueba una persona y la diseña `arquitecto-datos`). Todas en el esquema `monitoreo`, separadas de las tablas del negocio.

> Las políticas leen el rol desde el token (`auth.jwt() ->> 'rol'`); ajústalo a como el proyecto guarde los roles.

## 1. Bitácora de auditoría
```sql
create table monitoreo.bitacora (
  id bigint generated always as identity primary key,
  ocurrio_en timestamptz not null default now(),
  rastreo_id text not null,
  usuario_id uuid,                -- nunca nombre ni RUT
  rol text,
  accion text not null,           -- crear | editar | enviar | aprobar | rechazar | borrar | cambiar_permiso | exportar | ...
  entidad text not null,          -- tabla o dominio
  entidad_id text not null,
  cambios jsonb,                  -- {"estado": ["Borrador","Enviada"]} solo campos que cambiaron, sensibles enmascarados
  origen text                     -- web | api | tarea_programada
);
create index on monitoreo.bitacora (entidad, entidad_id, ocurrio_en desc);
create index on monitoreo.bitacora (usuario_id, ocurrio_en desc);
alter table monitoreo.bitacora enable row level security;
create policy bitacora_insertar on monitoreo.bitacora for insert to authenticated with check (true);
create policy bitacora_leer on monitoreo.bitacora for select to authenticated using (auth.jwt() ->> 'rol' in ('admin','auditor'));
-- sin políticas de update ni delete: nadie edita ni borra
```

## 2. Eventos (errores, comportamiento, seguridad, rendimiento)
```sql
create table monitoreo.eventos (
  id bigint generated always as identity primary key,
  ocurrio_en timestamptz not null default now(),
  tipo text not null,      -- error | envio_repetido | reintento | salio_sin_guardar | embudo_abandono | login_fallido | cuenta_bloqueada | acceso_inusual | api_externa | lento | reporte_usuario | despliegue
  codigo text,             -- PAT-7F3A
  rastreo_id text,
  usuario_id uuid,
  dominio text,
  pantalla text,
  detalle jsonb,           -- sin datos personales: conteos, duraciones, campo donde abandonó, navegador
  severidad text not null default 'info'   -- info | aviso | error | critico
);
create index on monitoreo.eventos (tipo, ocurrio_en desc);
create index on monitoreo.eventos (rastreo_id);
alter table monitoreo.eventos enable row level security;
create policy eventos_insertar on monitoreo.eventos for insert to authenticated with check (true);
create policy eventos_leer on monitoreo.eventos for select to authenticated using (auth.jwt() ->> 'rol' in ('admin','soporte'));
```

## 3. Consultas a datos personales (Ley 21.719)
```sql
create table monitoreo.consultas_personales (
  id bigint generated always as identity primary key,
  ocurrio_en timestamptz not null default now(),
  rastreo_id text not null,
  usuario_id uuid not null,
  fuente text not null,        -- API consultada
  motivo text not null,        -- acción o pantalla que la pidió
  referencia_hash text         -- hash del identificador consultado, nunca el dato
);
-- mismas políticas que la bitácora: insertar sí, leer solo admin/auditor, nadie edita ni borra
```

## 4. Borradores (no perder trabajo)
```sql
create table monitoreo.borradores (
  id bigint generated always as identity primary key,
  usuario_id uuid not null,
  formulario text not null,      -- ej. patentes.nueva
  entidad_id text,               -- null si es un registro nuevo
  datos jsonb not null,          -- sin campos de datos personales
  actualizado_en timestamptz not null default now(),
  vence_en timestamptz not null default now() + interval '7 days'
);
create unique index borradores_unico on monitoreo.borradores (usuario_id, formulario, coalesce(entidad_id, ''));
alter table monitoreo.borradores enable row level security;
create policy borradores_dueno on monitoreo.borradores for all to authenticated using (usuario_id = auth.uid()) with check (usuario_id = auth.uid());
```

## 5. Retención
Una tarea programada diaria (cron de Supabase o de Vercel) borra lo vencido según `docs/monitoreo/CONFIG.md`. Es la única que borra, y deja un evento `limpieza` con cuántas filas eliminó. La bitácora se borra solo pasado su plazo, nunca antes.

## Prisma
Si el proyecto usa Prisma, estas tablas se declaran como modelos con `@@schema("monitoreo")` y las políticas de permisos por fila van en la migración SQL (Prisma no las genera).
