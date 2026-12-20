# wordpress-site-launch

Skill para Claude que recoge, paso a paso, cómo lanzar una web WordPress profesional:
- dominio y hosting;
- instalación limpia;
- seguridad (un solo administrador, 2FA, página de acceso propia);
- correo y SMTP;
- textos legales;
- tema propio con formulario seguro;
- diseño a medida sin "aspecto de IA";
- releases en GitHub.

Nació de un lanzamiento real y recoge también los errores que se cometieron, para no repetirlos.

## Contenido
- `SKILL.md`: reglas y fases. Es lo que Claude lee al cargar la skill.
- `references/`: una guía por fase y las lecciones aprendidas.
- `templates/legal/`: aviso legal y política de privacidad con huecos para rellenar.
- `templates/theme/`: fragmentos de tema reutilizables (carga de CSS sin problemas de caché, Personalizador, formulario sin plugins).
- `scripts/build-theme-zip.sh`: empaqueta un tema en un zip listo para subir a WordPress.

## Instalación
**Claude Code (todas tus sesiones):**
```bash
git clone https://github.com/victorrm-git/wordpress-site-launch ~/.claude/skills/wordpress-site-launch
```
**Claude Code (un solo proyecto):** clónala en `.claude/skills/wordpress-site-launch` dentro del proyecto.

**claude.ai:** añade la skill desde Ajustes > Capacidades > Skills subiendo un zip de esta carpeta.

## Privacidad
Este repositorio es público y solo contiene material genérico. No añadas contraseñas, códigos de recuperación, direcciones de acceso al panel, nombres de usuario ni datos de clientes.

## Licencia
MIT. Ver `LICENSE`.
