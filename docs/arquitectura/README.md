# Arquitectura

## Módulos

```
app/Modules/
├── Users/                    usuarios, login, perfil
└── Logistics/
    ├── Attendance/           jornadas (tabla user_attendance)
    ├── TimeTracking/         viajes (tabla time_tracking), alertas de viaje
    ├── Overtime/             cálculo de horas extra (Ley 2101, festivos, nocturno)
    ├── Reports/              reportes
    └── Presentation/         controladores, vistas compartidas, View Composers
app/Common/                   Audit, ServiceResult, Csv, DateInput, middleware
```

Cada subdominio se divide en `Domain` → `Application` → `Infrastructure` / `Presentation`. Las reglas de dependencias están en el skill `.claude/skills/code-organization`.

## Tablas principales

| Tabla | Qué guarda |
|---|---|
| `users`, `roles`, `role_user` | Usuarios y su rol (Administrador / Conductor) |
| `user_attendance` | Entrada y salida de cada jornada (`is_manual`, `edited_at`) |
| `time_tracking` | Viajes: placa, origen, destino, km, aprobación |
| `audits` | Historial de cambios a jornadas y viajes, con motivo |

Agrega aquí diagramas o documentos cuando un módulo crezca (`<modulo>.md`).
