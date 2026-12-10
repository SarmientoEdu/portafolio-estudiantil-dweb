import os
import sys

errors = []


def check_dir(path):
    if not os.path.isdir(path):
        errors.append(f"Falta la carpeta: {path}")


def check_nonempty_file(path, min_bytes=1):
    if not os.path.isfile(path):
        errors.append(f"Falta el archivo: {path}")
    elif os.path.getsize(path) < min_bytes:
        errors.append(f"El archivo está vacío o es inválido (muy pequeño): {path}")


def check_folder_has_real_file(path):
    if not os.path.isdir(path):
        errors.append(f"Falta la carpeta: {path}")
        return
    files = [f for f in os.listdir(path) if f != ".gitkeep"]
    if not files:
        errors.append(f"La carpeta está vacía, falta tu evidencia: {path}")


# 1. Carpetas de primer nivel
top_folders = [
    "01-Portada",
    "02-Descripcion-del-Curso",
    "03-Presentacion-General-del-Estudiante",
    "04-Actividades",
    "05-Material-de-Clases",
    "06-Conclusion-Final",
]
for f in top_folders:
    check_dir(f)

# 2. Descripción del curso (deben subirlos los estudiantes, no vacíos)
check_nonempty_file("02-Descripcion-del-Curso/plan-de-contenido.pdf", min_bytes=10)
check_nonempty_file("02-Descripcion-del-Curso/planificacion-programa-semestral.pdf", min_bytes=10)

# 3. Portada / Presentación / Conclusión
check_nonempty_file("01-Portada/portada.md")
check_nonempty_file("03-Presentacion-General-del-Estudiante/presentacion.md")
check_nonempty_file("06-Conclusion-Final/conclusion.md")

# 4. Actividades
for i in range(1, 13):
    check_folder_has_real_file(f"04-Actividades/Labs/lab-{i:02d}")
for i in range(1, 3):
    check_nonempty_file(f"04-Actividades/Quizzes/quiz-{i:02d}/reflexion.md")
for i in range(1, 4):
    check_nonempty_file(f"04-Actividades/Parciales/parcial-{i:02d}/reflexion.md")
check_folder_has_real_file("04-Actividades/Trabajo-Semestral-Grupal")

# 5. Material de clases - nombres EXACTOS (provistos por el profesor)
modulo1_files = [
    "2026_Modulo_1_Desarrollo_Web_UTP.pdf",
]
modulo2_files = [
    "2026_MODULO2.pdf",
    "2026_MODULO2_Unidad2-css3-sintaxis-selectores.html",
]
modulo3_files = [
    "Módulo III · Unidad I_ Desarrollo de Aplicaciones Web.html",
    "Módulo III · Unidad II_ PHP.html",
]
modulo4_files = [
    "Módulo IV · Unidad I_ MySQL.html",
]

for fname in modulo1_files:
    check_nonempty_file(f"05-Material-de-Clases/Modulo-I/{fname}")
for fname in modulo2_files:
    check_nonempty_file(f"05-Material-de-Clases/Modulo-II/{fname}")
for fname in modulo3_files:
    check_nonempty_file(f"05-Material-de-Clases/Modulo-III/{fname}")
for fname in modulo4_files:
    check_nonempty_file(f"05-Material-de-Clases/Modulo-IV/{fname}")

if errors:
    print("❌ El portafolio NO cumple con la estructura requerida:\n")
    for e in errors:
        print(f"  - {e}")
    print(f"\nTotal de problemas encontrados: {len(errors)}")
    sys.exit(1)
else:
    print("✅ ¡Felicidades! Tu portafolio cumple con toda la estructura requerida.")
    sys.exit(0)
