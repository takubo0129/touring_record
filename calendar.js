const recordDates = {
    "2025-07-25": {
      title: "江ノ島ツーリング",
      from: "藤沢",
      to: "江ノ島",
      distance: "30km",
      cost: "2,000円",
      satisfaction: "★★★★★"
    },
    "2025-07-29": {
      title: "箱根ツーリング",
      from: "藤沢",
      to: "箱根",
      distance: "90km",
      cost: "3,500円",
      satisfaction: "★★★★☆"
    }
  };
  
  const calendarBody = document.getElementById("calendar-body");
  const monthYear = document.getElementById("month-year");
  let currentDate = new Date();
  
  function renderCalendar(date) {
    calendarBody.innerHTML = "";
  
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstDay = new Date(year, month, 1).getDay();
    const lastDate = new Date(year, month + 1, 0).getDate();
  
    monthYear.textContent = `${year}年${month + 1}月`;
  
    let row = document.createElement("tr");
    for (let i = 0; i < firstDay; i++) {
      row.appendChild(document.createElement("td"));
    }
  
    for (let d = 1; d <= lastDate; d++) {
      const cell = document.createElement("td");
      const dateStr = `${year}-${String(month + 1).padStart(2, "0")}-${String(d).padStart(2, "0")}`;
      cell.textContent = d;
  
      if (recordDates[dateStr]) {
        cell.classList.add("has-record");
        cell.addEventListener("click", () => {
          const record = recordDates[dateStr];
          showRecordModal(record);
        });
      }
  
      row.appendChild(cell);
      if ((firstDay + d) % 7 === 0 || d === lastDate) {
        calendarBody.appendChild(row);
        row = document.createElement("tr");
      }
    }
  }
  
  function showRecordModal(record) {
    document.getElementById("record-details").innerHTML = `
      <h3>${record.title}</h3>
      <p><strong>出発：</strong>${record.from}</p>
      <p><strong>目的地：</strong>${record.to}</p>
      <p><strong>距離：</strong>${record.distance}</p>
      <p><strong>費用：</strong>${record.cost}</p>
      <p><strong>満足度：</strong>${record.satisfaction}</p>
    `;
    document.getElementById("record-modal").style.display = "block";
  }
  
  document.getElementById("prev-month").addEventListener("click", () => {
    currentDate.setMonth(currentDate.getMonth() - 1);
    renderCalendar(currentDate);
  });
  document.getElementById("next-month").addEventListener("click", () => {
    currentDate.setMonth(currentDate.getMonth() + 1);
    renderCalendar(currentDate);
  });
  document.querySelector(".close").addEventListener("click", () => {
    document.getElementById("record-modal").style.display = "none";
  });
  
  renderCalendar(currentDate);
  