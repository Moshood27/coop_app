const fs = require('fs');
const path = require('path');
const { TextDecoder } = require('util');

function walk(dir, callback) {
    fs.readdirSync(dir).forEach( f => {
        let dirPath = path.join(dir, f);
        let isDirectory = fs.statSync(dirPath).isDirectory();
        isDirectory ?
            walk(dirPath, callback) : callback(path.join(dir, f));
    });
};

const decoder = new TextDecoder('utf-8', { fatal: true });

walk('frontend/src', (filePath) => {
    if (filePath.match(/\.(vue|js|ts|jsx|tsx)$/)) {
        try {
            const content = fs.readFileSync(filePath);
            decoder.decode(content);
        } catch (e) {
            console.log('Invalid UTF-8 in file:', filePath);
            console.log(e.message);
        }
    }
});
