<h2>Understand the topic</h2>
<p>A character encoding maps stored bytes to characters. UTF-8 supports a broad range of languages and is the normal choice for modern web pages. Save the file as UTF-8 and declare it early using meta charset. The server should also send a matching charset in Content-Type. A declaration cannot repair a file saved using the wrong encoding.</p>
<h2>Worked example</h2>
<pre><code>&lt;!doctype html&gt;
&lt;html lang=&quot;en&quot;&gt;&lt;head&gt;&lt;meta charset=&quot;utf-8&quot;&gt;&lt;title&gt;Names&lt;/title&gt;&lt;/head&gt;
&lt;body&gt;&lt;p&gt;Names from every language belong on the web.&lt;/p&gt;&lt;/body&gt;&lt;/html&gt;</code></pre>
<p>lang describes the language of the content, while charset describes how the bytes are decoded. They solve different problems.</p>
<h2>Practice</h2>
<p>Write the character encoding declaration for a UTF-8 document.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;meta charset=&quot;utf-8&quot;&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Garbled characters often indicate a mismatch between file encoding, server headers, and document metadata. Check all three.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
