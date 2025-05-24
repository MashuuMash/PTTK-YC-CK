===============================================================================
NOTE PROGRAM SETUP GUIDE
Authors:
  523H0039 – Pham Nguyen Duy Khang
  523H0055 – Tran Vu Nhat Minh
  523H0097 – Nguyen Cong Thinh

===============================================================================
REQUIREMENTS
Before you begin, make sure the following are installed:

Docker Desktop: https://www.docker.com/products/docker-desktop/

Composer: https://getcomposer.org/download/

Node.js & npm: https://nodejs.org/ 

===============================================================================
INSTALLATION STEPS
1. Install Docker Desktop and follow the setup instructions.

2. Navigate to the project directory:
523H0039_PhamNguyenDuyKhang_523H0055_TranVuNhatMinh_523H0097_NguyenCongThinh\source\www

3. Open a terminal in that directory:

Windows: Right-click > Open PowerShell or Command Prompt

macOS/Linux: Use Terminal and cd into the directory

4. Start Docker Compose:
docker-compose up --build

5. Install PHP dependencies with Composer:
If Composer is not installed, download it using the link above. Then run:
composer install
composer require phpmailer/phpmailer

6. Set up the WebSocket server:
a. Initialize npm:
npm init -y
b. Install Socket.IO:
npm install socket.io
c. Start the server:
node websocket-server.js

===============================================================================
RUNNING THE APP
Open your browser and go to:

Web Application:
http://localhost:8080
or
http://<your_ipv4_address>:8080

Access MySQL / phpMyAdmin:
http://localhost:8888
or
http://<your_ipv4_address>:8888
Username: root
Password: root

Tip: Devices on the same local network (phones or other computers, etc.) can access the app using your IPv4 address.

===============================================================================
NOTES & TROUBLESHOOTING
Internet is required on the first run to pull Docker images and install npm packages.

Make sure Docker, Composer, Node.js, and PHP are added to your system's PATH/environment variables.

Keep websocket-server.js running in a separate terminal for real-time features.

Avoid port conflicts—ensure nothing else is using ports 8080 or 8888.

Recommended PHP version: 7.4 or higher.

If phpMyAdmin shows errors, wait for all Docker containers to fully start, then refresh the page.

===============================================================================
CONTACT US
  Pham Nguyen Duy Khang: 523H0039@student.tdtu.edu.vn
  Tran Vu Nhat Minh: 523H0055@student.tdtu.edu.vn
  Nguyen Cong Thinh: 523H0097@student.tdtu.edu.vn

===============================================================================
                     End of Setup Guide