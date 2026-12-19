const fs = require('fs');
const filePath = 'frontend/src/views/Dashboard_restored.vue';
let content = fs.readFileSync(filePath);
if (content[0] === 0xFF && content[1] === 0xFE) {
    content = content.slice(2);
}
const text = content.toString('utf16le');
fs.writeFileSync(filePath, text, 'utf8');
console.log('Converted ' + filePath + ' to UTF-8 (removed BOM)');
