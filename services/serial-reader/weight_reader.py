from flask import Flask, jsonify
import threading, time, serial, re, serial.tools.list_ports, configparser, os, requests

# ----------------------------
# 🔧 Server Configuration
# ----------------------------
SERVER_CONF = {
    "base_url": "http://192.168.1.17/services/api/weigh_reads.php", # ต้องแก้ไขให้ตรงกับserver ที่เชื่อมต่อ เพื่อยิงไปหา API weigh_reads.php
    # For test "http://localhost/scale-weighing-system/services/api/weigh_reads.php" 
    # For production "http://192.168.1.17/services/api/weigh_reads.php"
    "station_code": "WS01",
    "api_key": "88888888",
    "interval_sec": 0.3,
    "timeout_sec": 3,
    "verify_tls": False
}

# ----------------------------
# 🌐 Flask App
# ----------------------------
app = Flask(__name__)
latest_weight = {
    "parsed_weight": 0.0,
    "raw_value": "Initializing...",
    "timestamp": None,
    "status": "disconnected",
    "source_device": None
}
weight_lock = threading.Lock()

NO_DATA_TIMEOUT = 3.0
CONFIG_FILE = "weight_reader.ini"

# ----------------------------
# ⚙️ Cache last COM port
# ----------------------------
def save_last_port(port_name: str):
    cfg = configparser.ConfigParser()
    if os.path.exists(CONFIG_FILE):
        cfg.read(CONFIG_FILE)
    if "CACHE" not in cfg:
        cfg["CACHE"] = {}
    cfg["CACHE"]["last_port"] = port_name
    with open(CONFIG_FILE, "w") as f:
        cfg.write(f)

def load_last_port() -> str | None:
    if not os.path.exists(CONFIG_FILE):
        return None
    cfg = configparser.ConfigParser()
    cfg.read(CONFIG_FILE)
    return cfg.get("CACHE", "last_port", fallback=None)

# ----------------------------
# 🔍 ค้นหาเครื่องชั่งอัตโนมัติ
# ----------------------------
def find_scale_port():
    cached = load_last_port()
    if cached:
        print(f"🧠 ใช้พอร์ตจาก cache ล่าสุด: {cached}")
        try:
            ser = serial.Serial(cached, baudrate=9600, timeout=0.3)
            time.sleep(0.2)
            test_line = ser.readline().decode(errors='ignore').strip()
            ser.close()
            if test_line and re.search(r"\d", test_line):
                print(f"✅ พอร์ต {cached} ใช้งานได้ (cache)")
                return cached
            else:
                print(f"⚠️ พอร์ต {cached} ไม่มีข้อมูล จะค้นหาใหม่...")
        except Exception:
            print(f"⚠️ พอร์ต {cached} ใช้งานไม่ได้ จะค้นหาใหม่...")

    ports = serial.tools.list_ports.comports()
    print("🔎 กำลังค้นหาเครื่องชั่ง RS232 ...")
    for p in ports:
        port_name = p.device
        print(f"ตรวจพบพอร์ต: {port_name} ({p.description})")
        try:
            ser = serial.Serial(port_name, baudrate=9600, timeout=0.3)
            time.sleep(0.2)
            test_line = ser.readline().decode(errors='ignore').strip()
            ser.close()
            if test_line and re.search(r"\d", test_line):
                print(f"✅ พบพอร์ตที่มีข้อมูล: {port_name} ({test_line})")
                save_last_port(port_name)
                return port_name
        except Exception:
            continue

    print("⚠️ ไม่พบเครื่องชั่ง RS232 ที่มีข้อมูล.")
    return None

# ----------------------------
# 🔁 อ่านค่าจากเครื่องชั่งต่อเนื่อง
# ----------------------------
def read_from_scale():
    global latest_weight
    BAUD_RATE = 9600
    serial_port = None

    while True:
        if not serial_port:
            serial_port = find_scale_port()
            if not serial_port:
                time.sleep(2)
                continue

        try:
            ser = serial.Serial(serial_port, BAUD_RATE, timeout=0.2)
            print(f"📡 เริ่มอ่านข้อมูลจาก {serial_port}")

            with weight_lock:
                latest_weight["status"] = "connected"
                latest_weight["source_device"] = serial_port

            while ser.is_open:
                raw_line = ser.readline().decode("utf-8", errors="ignore").strip()
                if not raw_line:
                    with weight_lock:
                        ts = latest_weight.get("timestamp")
                        if ts and time.time() - ts > NO_DATA_TIMEOUT:
                            latest_weight = {
                                "parsed_weight": 0.0,
                                "raw_value": "No signal / Disconnected",
                                "timestamp": None,
                                "status": "disconnected",
                                "source_device": serial_port
                            }
                    continue

                clean = re.sub(r"[^\x20-\x7E]", "", raw_line)
                match = re.search(r"(\d+\.?\d*)", clean)
                if match:
                    value = float(match.group(1))
                    with weight_lock:
                        latest_weight = {
                            "parsed_weight": value,
                            "raw_value": clean,
                            "timestamp": time.time(),
                            "status": "connected",
                            "source_device": serial_port
                        }
                        print(f"✅ อ่านได้จาก {serial_port}: {value}")

        except serial.SerialException:
            print(f"⚠️ พอร์ต {serial_port} หายหรือถูกใช้งาน จะค้นหาใหม่...")
            serial_port = None
            with weight_lock:
                latest_weight = {
                    "parsed_weight": 0.0,
                    "raw_value": "Port lost / Reconnecting...",
                    "timestamp": None,
                    "status": "disconnected",
                    "source_device": serial_port
                }
            time.sleep(2)
        except Exception as e:
            print(f"⚠️ Error: {e}")
            serial_port = None
            with weight_lock:
                latest_weight = {
                    "parsed_weight": 0.0,
                    "raw_value": f"Error: {e}",
                    "timestamp": None,
                    "status": "error",
                    "source_device": serial_port
                }
            time.sleep(2)

# ----------------------------
# 🌐 Flask API Endpoint
# ----------------------------
@app.route("/weigh_reads", methods=["GET"])
def get_weight():
    with weight_lock:
        data = latest_weight.copy()
    return jsonify({"success": True, "data": data})

# ----------------------------
# 🚀 Push Loop
# ----------------------------
def load_server_conf():
    return (
        SERVER_CONF["base_url"],
        SERVER_CONF["station_code"],
        SERVER_CONF["api_key"],
        SERVER_CONF["interval_sec"],
        SERVER_CONF["timeout_sec"],
        SERVER_CONF["verify_tls"],
    )

def push_loop():
    base, station, key, interval, timeout, verify_tls = load_server_conf()
    if not (base and station and key):
        print("⚠️ SERVER config ไม่ครบ (base_url/station_code/api_key) จะไม่ push")
        return
    print(f"🔗 เริ่ม push น้ำหนักไปเซิร์ฟเวอร์: {base}  as {station}")

    backoff = interval
    while True:
        try:
            with weight_lock:
                data = latest_weight.copy()
            payload = {
                "station_code": station,
                "api_key": key,
                "parsed_weight": data.get("parsed_weight", 0.0),
                "raw_value": data.get("raw_value", ""),
                "timestamp": data.get("timestamp"),
                "status": data.get("status", "disconnected"),
                "source_device": data.get("source_device")
            }
            r = requests.post(base, json=payload, timeout=timeout, verify=verify_tls)
            if r.status_code == 200:
                backoff = interval
            else:
                print(f"⚠️ Push fail HTTP {r.status_code}: {r.text[:120]}")
                backoff = min(backoff*2, 10)
        except Exception as e:
            print(f"⚠️ Push error: {e}")
            backoff = min(backoff*2, 10)
        time.sleep(backoff)

if __name__ == "__main__":
    t = threading.Thread(target=read_from_scale, daemon=True)
    t.start()
    t2 = threading.Thread(target=push_loop, daemon=True)
    t2.start()
    print("✅ Weight Reader พร้อมใช้งานที่ http://127.0.0.1:5000/weigh_reads")
    app.run(host="0.0.0.0", port=5000, debug=False)
