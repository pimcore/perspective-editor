# Update Notes

## Update to Version 2.2.3
### Security
- Only administrators can set or change the SQL settings (`where`, `having`, `joins`) of custom views. Other users
  with the view edit permission can still save views as long as these settings stay unchanged.
- The SQL settings of custom views are validated more strictly: `;`, SQL comments (`--`, `#`, `/* */`) and keywords
  such as `INSERT`, `UPDATE`, `SET` or `SLEEP` are refused, also in join conditions and columns. Join tables and
  aliases must be plain identifiers. Views containing such tokens must be adjusted before they can be saved again.

## Update to Version 1.8
### General
- Dropped support of Pimcore 10, bumped minimum requirement of `pimcore/pimcore` to `^11.2`. Replaced all `$request->get()` with their explicit input source.