// Genera la huella de la contraseña del panel de asesores (/admin) sin guardar la contraseña.
// Uso: node scripts/clave-admin.mjs  → escribe la contraseña (no se ve) y copia la línea que imprime
// en comunicalo-config.php del servidor. La huella no permite recuperar la contraseña.
import crypto from 'node:crypto';
import readline from 'node:readline';

const ITERACIONES = 200000;

function preguntar(texto) {
  return new Promise((ok) => {
    const rl = readline.createInterface({ input: process.stdin, output: process.stdout, terminal: true });
    // Oculta lo que se escribe
    rl._writeToOutput = (s) => { if (s.includes(texto)) process.stdout.write(s); };
    rl.question(texto, (r) => { rl.close(); process.stdout.write('\n'); ok(r); });
  });
}

const clave = await preguntar('Contraseña nueva del panel: ');
if (clave.length < 10) {
  console.error('Usa al menos 10 caracteres.');
  process.exit(1);
}
if ((await preguntar('Repítela: ')) !== clave) {
  console.error('No coinciden.');
  process.exit(1);
}

const sal = crypto.randomBytes(16);
const huella = crypto.pbkdf2Sync(clave, sal, ITERACIONES, 32, 'sha256');
console.log('\nAgrega esta línea en comunicalo-config.php (dentro del arreglo):\n');
console.log(`  'admin_clave' => 'pbkdf2$sha256$${ITERACIONES}$${sal.toString('base64')}$${huella.toString('base64')}',\n`);
