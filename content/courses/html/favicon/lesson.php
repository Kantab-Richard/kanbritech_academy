<h2>Understand the topic</h2>
<p>A favicon identifies a site in browser tabs and bookmarks. Declare an icon link in head and provide a real image resource. Browsers can choose among icons of different sizes and formats. This icon does not replace the document title or visible branding. Browser caching can delay a changed icon, so test its URL separately when debugging.</p>
<h2>Worked example</h2>
<pre><code>&lt;!-- Inside the head element --&gt;
&lt;link rel=&quot;icon&quot; type=&quot;image/png&quot; href=&quot;/assets/icons/kanbritech_favicon.png&quot;&gt;
&lt;title&gt;Academy timetable&lt;/title&gt;</code></pre>
<p>The icon link points to the image already used by this project. A favicon change affects browser chrome rather than creating an image inside body.</p>
<h2>Practice</h2>
<p>Add a PNG favicon named icon.png stored beside your page.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;link rel=&quot;icon&quot; type=&quot;image/png&quot; href=&quot;icon.png&quot;&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not point the icon link to a nonexistent file. Verify the resource path before assuming the browser does not support your declaration.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
