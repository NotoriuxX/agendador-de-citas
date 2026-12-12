---
name: variantes-ui
description: Crear 2 o 3 variantes de una pantalla o componente (tabla vs tarjetas vs gráfico, formulario corto vs por pasos) para comparar formas de captar y mostrar información en el prototipo, sin duplicar la lógica.
---

# Variantes de UI para comparar

## Idea
**Un solo hook con los datos** y **varias vistas** que lo usan. La lógica y la conexión a la API se escriben una vez; solo cambia la presentación.

## Estructura
```
modules/<dominio>/
├── hooks/useReservas.ts            # datos, cargando, error (UNO solo)
└── pages/ReservasPage.tsx          # elige la variante
    variantes/
    ├── ReservasTabla.tsx           # variante A
    ├── ReservasTarjetas.tsx        # variante B
    └── ReservasCalendario.tsx      # variante C
```

## Selector por URL (`?v=a|b|c`)
```tsx
// pages/ReservasPage.tsx
import { useSearchParams } from 'react-router-dom';
import { useReservas } from '../hooks/useReservas';
import { ReservasTabla } from './variantes/ReservasTabla';
import { ReservasTarjetas } from './variantes/ReservasTarjetas';

const VARIANTES = { a: ReservasTabla, b: ReservasTarjetas } as const;

export function ReservasPage() {
  const [params] = useSearchParams();
  const v = (params.get('v') ?? 'a') as keyof typeof VARIANTES;
  const Vista = VARIANTES[v] ?? ReservasTabla;
  const datos = useReservas();
  return <Vista {...datos} />;
}
```
Cada variante recibe las mismas props (`{ reservas, cargando, error }`).

## Para captar información (formularios)
Lo mismo: un hook `useCrearReserva()` con la validación del contrato, y variantes de formulario (todo en una pantalla, por pasos, chat-like).

## Reglas
- Máximo 3 variantes por pantalla.
- Anota en el `MODULE.md` → "Variantes en prueba" cuáles existen y qué se quiere comparar.
- Al decidir: se deja la ganadora, se borran las demás y se elimina el selector. La limpieza queda anotada como deuda de prototipo hasta que se haga.
