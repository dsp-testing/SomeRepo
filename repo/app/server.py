import http.server
import socketserver
from app.user import authenticate
from app.files import read_file_content

PORT = 8080

class Handler(http.server.SimpleHTTPRequestHandler):
    def do_GET(self):
        if self.path.startswith('/login'):
            username = self.headers.get('Username')
            password = self.headers.get('Password')
            if authenticate(username, password):
                self.send_response(200)
                self.end_headers()
                self.wfile.write(b'Login successful!')
            else:
                self.send_response(401)
                self.end_headers()
                self.wfile.write(b'Unauthorized')
        elif self.path.startswith('/file'):
            filename = self.path.split('/')[-1]
            content = read_file_content(filename)
            self.send_response(200)
            self.end_headers()
            self.wfile.write(content.encode())
        else:
            self.send_response(404)
            self.end_headers()
            self.wfile.write(b'Not found')

def run():
    with socketserver.TCPServer(("", PORT), Handler) as httpd:
        print(f"Serving at port {PORT}")
        httpd.serve_forever()

if __name__ == "__main__":
    run()
