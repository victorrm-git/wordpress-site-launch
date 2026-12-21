# 8. Release

## Flujo
1. **Genera el zip** con `scripts/build-theme-zip.sh` (la carpeta del zip debe llamarse igual que el tema instalado para que WordPress lo reemplace y conserve los ajustes).
2. **El usuario lo prueba primero:** Apariencia > Temas > Añadir nuevo > Subir tema > "Reemplazar el actual por el subido". Luego purgar caché (LiteSpeed > Purgar todo) y Ctrl + F5.
   - Recomienda subir el zip en lugar de copiar archivos con el gestor de archivos: sustituye todo de una vez y no se olvida ningún archivo nuevo.
3. **Solo cuando confirme que funciona:** commit, rama `release/X.Y.Z` y push a `main` y a la rama de release.
4. **Registro de cambios en el README**, con secciones Añadido, Cambiado, Corregido y Quitado por versión.

## Si se suben archivos sueltos
Sube primero los archivos nuevos (`inc/...`), después `functions.php` y al final las plantillas que usan sus funciones (`footer.php`, etc.). Al revés, la web da error fatal mientras falta un archivo. Purga la caché al terminar.

Si el tema lleva la fase 9, pasa `scripts/check-agents.sh` después de cada release.

## Versiones
- `Version:` en `style.css` y la constante de versión en `functions.php` deben coincidir con la release.
- **Nunca repitas un número ya publicado**, ni al "reordenar" versiones. Si hay que corregir algo, sube el parche (1.0.0 → 1.0.1).
- Aun así, carga los CSS con `filemtime` (ver fase 6) para que la caché no dependa del número.

## Repositorio
- Privado para el tema de un cliente o proyecto concreto. Público solo para contenido genérico (como esta skill).
- `.gitignore` con `node_modules/`, capturas de trabajo, zips y cualquier `.env`.
- Nada de credenciales, URL de acceso ni datos personales en el historial.
