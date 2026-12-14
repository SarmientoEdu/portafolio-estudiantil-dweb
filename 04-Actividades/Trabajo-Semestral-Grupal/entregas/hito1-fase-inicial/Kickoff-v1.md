# Hito 1 – Fase Inicial

## Tabla de contenido

- [Contexto y problema](#contexto-y-problema)
- [Roles y usuarios](#roles-y-usuarios)
- [Módulos](#módulos)
- [Entidades](#entidades)
- [Fuera de alcance](#fuera-de-alcance)
- [Diferenciadores](#diferenciadores)

---

## Contexto y problema

1. Agendar citas de manera automática, tomando en cuenta los días feriados nacionales, la toma de posesión del presidente, lunes de carnaval y martes de carnaval.
2. Reagendar citas por cancelación o por falta del médico.
3. Que pueda ser usada por diferentes clínicas privadas (Minimed).
4. Que no se agenden citas en papel y que la persona no tenga que asistir físicamente, ya que la herramienta estaría disponible 24 horas.
5. Disponibilidad del médico.

## Roles y usuarios

| Rol | Responsabilidades |
|---|---|
| **Usuario** | Solicitar citas. |
| **Recepción** | Validar la llegada del paciente, cambiar citas (por falta del médico) y cancelar o reagendar citas a solicitud del cliente. |
| **Administrador** | Crear usuarios, configurar horarios y servicios. Gestión de usuarios. |
| **Médico** | Ver su horario y los pacientes que le toca atender; registrar una nota de cada consulta. |

## Módulos

1. **Mantenimiento**
   - Creación de usuario
   - Modificación de usuario
   - Creación de roles
2. **Consulta**
   - Consulta de citas
   - Consulta de usuarios
   - Catálogo de servicios
3. **Reportes**
   - Informe de citas mensuales
   - Informe de citas por médico
   - Informe de ausentismo y ocupación por médico
   - Informe de citas canceladas
   - Informe de citas por especialidad
4. **Gestión de agenda**
   - Reservar, reprogramar o cancelar cita
5. **Historial médico**
   - Agregar información del paciente atendido

## Entidades

- Roles
- Citas
- Horarios
- Cliente
- Especialidad
- Médico

## Fuera de alcance

- Pago en línea
- Mensajes de WhatsApp

## Diferenciadores

- **Disponibilidad** 24/7.
- **Amigable** y de fácil uso.
- **Evitar contacto innecesario** con el usuario.
