const { execSync } = require('child_process');
const commits = execSync('git log --format=%H frontend/src/views/Dashboard.vue').toString().split('\n').filter(Boolean);

for (const commit of commits) {
    try {
        const count = parseInt(execSync(`powershell -Command "(git show ${commit}:frontend/src/views/Dashboard.vue).Count"`).toString().trim());
        console.log(`${commit}: ${count} lines`);
        if (count > 10) {
            console.log(`Found healthy commit: ${commit}`);
            break;
        }
    } catch (e) {
        console.log(`${commit}: error`);
    }
}
