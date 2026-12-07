// Apaga só o que o Vite gera em public/ (o index.php e o .htaccess ficam).
import fs from 'node:fs';
for (const alvo of ['public/assets', 'public/img', 'public/index.html']) fs.rmSync(alvo, { recursive: true, force: true });
