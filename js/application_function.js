function drawSkillRing(id, target, color, intervalMs) {
  var canvas = document.getElementById(id);
  if (!canvas) return;
  var ctx = canvas.getContext("2d");
  var percent = 0;
  var start = 4.72;
  var width = ctx.canvas.width;
  var height = ctx.canvas.height;
  var timer = setInterval(function () {
    var diff = (percent / 100 * Math.PI * 2 * 10).toFixed(2);
    ctx.clearRect(0, 0, width, height);
    ctx.lineWidth = 8;
    ctx.fillStyle = color;
    ctx.strokeStyle = color;
    ctx.textAlign = "center";
    ctx.font = "30px Radley";
    ctx.fillText(percent + "%", 0.5 * width + 2, 0.5 * height + 8, width);
    ctx.beginPath();
    ctx.arc(60, 60, 55, start, diff / 10 + start, false);
    ctx.stroke();
    if (percent >= target) clearTimeout(timer);
    percent++;
  }, intervalMs);
}

var doughnutIds = ["doughnut", "doughnut2", "doughnut3", "doughnut4"];
for (var i = 0; i < doughnutIds.length; i++) {
  var el = document.getElementById(doughnutIds[i]);
  if (!el) continue;
  var dctx = el.getContext("2d");
  dctx.lineWidth = 5;
  dctx.fillStyle = "#eaeaea";
  dctx.strokeStyle = "#eaeaea";
  dctx.beginPath();
  dctx.arc(60, 60, 55, 4.72, 15, false);
  dctx.stroke();
}

function loadSkills1() { drawSkillRing("skill1", 88, "#e20950", 20); }
function loadSkills2() { drawSkillRing("skill2", 90, "#10b76b", 30); }
function loadSkills3() { drawSkillRing("skill3", 93, "#1194f6", 40); }
function loadSkills4() { drawSkillRing("skill4", 90, "#f8b930", 50); }

window.addEventListener("load", function () {
  loadSkills1();
  loadSkills2();
  loadSkills3();
  loadSkills4();
});