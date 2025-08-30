<script type="text/javascript">
        var gk_isXlsx = false;
        var gk_xlsxFileLookup = {};
        var gk_fileData = {};
        function filledCell(cell) {
          return cell !== '' && cell != null;
        }
        function loadFileData(filename) {
        if (gk_isXlsx && gk_xlsxFileLookup[filename]) {
            try {
                var workbook = XLSX.read(gk_fileData[filename], { type: 'base64' });
                var firstSheetName = workbook.SheetNames[0];
                var worksheet = workbook.Sheets[firstSheetName];

                // Convert sheet to JSON to filter blank rows
                var jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1, blankrows: false, defval: '' });
                // Filter out blank rows (rows where all cells are empty, null, or undefined)
                var filteredData = jsonData.filter(row => row.some(filledCell));

                // Heuristic to find the header row by ignoring rows with fewer filled cells than the next row
                var headerRowIndex = filteredData.findIndex((row, index) =>
                  row.filter(filledCell).length >= filteredData[index + 1]?.filter(filledCell).length
                );
                // Fallback
                if (headerRowIndex === -1 || headerRowIndex > 25) {
                  headerRowIndex = 0;
                }

                // Convert filtered JSON back to CSV
                var csv = XLSX.utils.aoa_to_sheet(filteredData.slice(headerRowIndex)); // Create a new sheet from filtered array of arrays
                csv = XLSX.utils.sheet_to_csv(csv, { header: 1 });
                return csv;
            } catch (e) {
                console.error(e);
                return "";
            }
        }
        return gk_fileData[filename] || "";
        }
        </script><?php
// index.php
// Frontend for Hoofly agricultural assistant
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Hoofly — Agricultural Assistant</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#0f1724;--card:#0b1220;--muted:#9aa4b2;--accent:#8be56a;--glass: rgba(255,255,255,0.04)}
        *{box-sizing:border-box;font-family:Inter,system-ui,Arial;}
        body{margin:0;background:linear-gradient(180deg,#071028 0%, #0f1724 100%);color:#e6eef6;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px}
        .app{width:100%;max-width:980px}
        .header{display:flex;align-items:center;gap:16px;margin-bottom:18px}
        .logo{width:64px;height:64px;border-radius:12px;background:linear-gradient(135deg,#184a2b,#08324a);display:flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(11,17,24,0.6)}
        .logo h1{margin:0;font-size:22px;letter-spacing:0.5px}
        .title{flex:1}
        .title h2{margin:0;font-weight:800;font-size:20px}
        .title p{margin:4px 0 0;color:var(--muted);font-size:13px}

        .card{background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));border-radius:14px;padding:18px;box-shadow:0 10px 30px rgba(2,6,23,0.7)}
        .split{display:grid;grid-template-columns:1fr 360px;gap:16px}

        /* chat column */
        .chat{display:flex;flex-direction:column;height:64vh;min-height:480px}
        .messages{flex:1;overflow:auto;padding:12px;border-radius:8px;background:linear-gradient(180deg, rgba(255,255,255,0.01), rgba(255,255,255,0.00));}
        .msg{max-width:78%;padding:10px 12px;margin:8px 0;border-radius:10px;line-height:1.35}
        .msg.user{margin-left:auto;background:linear-gradient(180deg,#062b1a,#063022);border:1px solid rgba(139,229,106,0.08)}
        .msg.assistant{background:linear-gradient(180deg,#08102a,#071022);border:1px solid rgba(255,255,255,0.03)}

        .composer{display:flex;gap:8px;padding-top:10px}
        .composer textarea{flex:1;resize:none;border-radius:10px;padding:12px;border:0;background:var(--glass);color:inherit;min-height:56px}
        .btn{background:linear-gradient(90deg,#2aa84f,#57d07a);border:none;padding:12px 16px;border-radius:10px;font-weight:700;color:#062117;cursor:pointer}
        .btn:active{transform:translateY(1px)}

        /* side column */
        .side{display:flex;flex-direction:column;height:64vh;min-height:480px}
        .panel{padding:12px;border-radius:10px;background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));margin-bottom:12px}
        .examples button{display:block;width:100%;text-align:left;padding:8px 10px;margin:6px 0;border-radius:8px;background:transparent;border:1px solid rgba(255,255,255,0.03);cursor:pointer}
        .muted{color:var(--muted);font-size:13px}

        footer{margin-top:12px;text-align:center;color:var(--muted);font-size:12px}

        @media(max-width:900px){.split{grid-template-columns:1fr} .side{order:2;height:auto}}
    </style>
</head>
<body>
<div class="app">
    <div class="header">
        <div class="logo"><h1 style="font-size:18px;margin:0">Ho</h1></div>
        <div class="title">
            <h2>Hoofly — Your farm assistant</h2>
            <p>Quick farming advice, disease flags, planting tips, feed mixing & practical checks.</p>
        </div>
        <div style="text-align:right">
            <div class="muted">Model: Gemini 1.5 Flash</div>
        </div>
    </div>

    <div class="card split">
        <div class="chat">
            <div id="messages" class="messages" aria-live="polite"></div>
            <div class="composer">
                <textarea id="input" placeholder="Ask Hoofly: How much feed for a 250kg cow?"></textarea>
                <button id="send" class="btn">Send</button>
            </div>
            <div style="margin-top:8px;display:flex;gap:8px;align-items:center">
                <div class="muted">Tip: Try: "Diagnose lameness signs in dairy cow"</div>
            </div>
        </div>

        <aside class="side">
            <div class="panel">
                <div style="font-weight:700;margin-bottom:6px">Quick actions</div>
                <div class="examples">
                    <button data-example="How much concentrate for a 300kg beef steer gaining 1kg/day?">Feed calculation</button>
                    <button data-example="My cow has drooling, blisters on mouth and high temperature. What should I do?">FMD triage</button>
                    <button data-example="Best low-cost ways to control ticks on cattle in a humid area?">Tick control</button>
                </div>
            </div>

            <div class="panel">
                <div style="font-weight:700;margin-bottom:6px">Conversation</div>
                <div class="muted">Hoofly keeps a short local history for context. Clear it by reloading the page.</div>
            </div>

            <div class="panel" style="flex:1;display:flex;flex-direction:column;justify-content:center;align-items:center">
                <div style="font-weight:700;margin-bottom:6px">Made for smallholders</div>
                <div class="muted">Local-first advice, lean on low-cost fixes and ask for photos when necessary.</div>
            </div>
        </aside>
    </div>

    <footer class="muted">Powered by Vercel and Google Gemini API</footer>
</div>

<script>
const messagesEl = document.getElementById('messages');
const inputEl = document.getElementById('input');
const sendBtn = document.getElementById('send');
let history = [];

function appendMessage(text, role='assistant'){
    const div = document.createElement('div');
    div.className = 'msg ' + (role==='user' ? 'user' : 'assistant');
    div.textContent = text;
    messagesEl.appendChild(div);
    messagesEl.scrollTop = messagesEl.scrollHeight - messagesEl.clientHeight;
}

sendBtn.addEventListener('click', send);
inputEl.addEventListener('keydown', e=>{ if(e.key==='Enter' && !e.shiftKey){ e.preventDefault(); send(); } });

function send(){
    const text = inputEl.value.trim();
    if(!text) return;
    appendMessage(text, 'user');
    history.push({role:'user', text});
    inputEl.value = '';

    // show typing indicator
    const typing = document.createElement('div'); typing.className='msg assistant'; typing.id='typing'; typing.textContent='Hoofly is thinking...'; messagesEl.appendChild(typing);
    messagesEl.scrollTop = messagesEl.scrollHeight;

    fetch('/api/chat', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({message: text, history})
    }).then(r => r.json()).then(data => {
        const tEl = document.getElementById('typing'); if(tEl) tEl.remove();
        if(data.error){ appendMessage('Error: ' + (data.error || 'unknown'), 'assistant'); console.error(data); return; }
        const reply = data.reply || 'No reply';
        appendMessage(reply, 'assistant');
        history.push({role:'assistant', text:reply});
    }).catch(err => {
        const tEl = document.getElementById('typing'); if(tEl) tEl.remove();
        appendMessage('Network error. Check console.', 'assistant'); console.error(err);
    });
}

// quick examples
Array.from(document.querySelectorAll('.examples button')).forEach(b=>{
    b.addEventListener('click', ()=>{ inputEl.value = b.dataset.example; inputEl.focus(); });
});

// greet
appendMessage('Hello! I\'m Hoofly — tell me about your animals, crops or problem and I\'ll give practical steps.', 'assistant');
</script>
</body>
</html>