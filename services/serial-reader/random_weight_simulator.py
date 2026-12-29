import serial
import time
import random

PORT = 'COM8'
BAUD = 9600

# เปิดพอร์ตเชื่อมต่อกับเครื่องจำลอง RS232
ser = serial.Serial(PORT, BAUD, timeout=0, write_timeout=0)
ser.dsrdtr = False
ser.rtscts = False

try:
    while True:
        # ✅ สุ่มน้ำหนักในช่วง 101.00 - 199.99 กก.
        weight = round(random.uniform(101.0, 199.99), 2)
        try:
            ser.write(f"{weight}\r\n".encode())
            print(f"Sent: {weight}")
        except serial.SerialTimeoutException:
            print("⚠️ Write timeout, skipping...")
        time.sleep(0.8)  # ส่งข้อมูลทุก 0.8 วินาที

except KeyboardInterrupt:
    print("\nStopped by user")

finally:
    ser.close()
